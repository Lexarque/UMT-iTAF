<?php

declare(strict_types=1);

namespace App\Shared\Adapters\Gemini;

use App\Shared\Adapters\Contracts\AiServiceAdapterInterface;
use App\Shared\Adapters\MockAiServiceAdapter;
use App\Shared\Enums\RiskLevel;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Token-guarded Gemini REST adapter (UC-07, FR-AI-01, NFR-08).
 *
 * Precautions enforced:
 *  - Sends API key via `x-goog-api-key` header (never in query string/logs)
 *  - Strict allowlist of aggregated numeric metrics only (no PII / raw DB rows)
 *  - Hard output token cap (`maxOutputTokens` <= 512, default 300) + structured JSON schema
 *  - Thinking budget set to 0 for low latency & zero wasted reasoning tokens
 *  - Fail-fast 3s connect / 10s total timeout with ZERO retries
 *  - Daily global call cap via AiQuotaGuard + automatic rule-based fallback
 */
final class GeminiAiServiceAdapter implements AiServiceAdapterInterface
{
    /** @var list<string> */
    private const ALLOWED_METRIC_KEYS = [
        'session_code',
        'unit_scope',
        'total_offerings',
        'approved_offerings',
        'pending_offerings',
        'rejected_offerings',
        'approval_pct',
        'overloaded_staff_count',
        'clash_count',
        'pending_room_requests',
        'avg_room_utilization_pct',
        'unit_highlights',
    ];

    public function __construct(
        private readonly MockAiServiceAdapter $fallback,
        private readonly AiQuotaGuard $quotaGuard,
    ) {}

    public function generateExecutiveInsight(array $metrics): array
    {
        $enabled = (bool) config('services.ai.enabled', false);
        $apiKey = (string) config('services.ai.key', '');
        $baseUrl = rtrim((string) config('services.ai.url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $model = ltrim((string) config('services.ai.model', 'gemini-flash-lite-latest'), '/');
        $model = str_starts_with($model, 'models/') ? substr($model, 7) : $model;

        if (! $enabled || $apiKey === '') {
            return $this->fallbackWithReason($metrics, 'disabled_or_missing_key', $model);
        }

        if (! $this->quotaGuard->consumeOneSlot()) {
            Log::warning('ai.gemini.daily_limit_reached', [
                'daily_limit' => $this->quotaGuard->dailyLimit(),
                'model' => $model,
            ]);

            return $this->fallbackWithReason($metrics, 'daily_limit_reached', $model);
        }

        $sanitizedMetrics = $this->sanitizeMetrics($metrics);
        $maxOutputTokens = min(512, max(128, (int) config('services.ai.max_output_tokens', 300)));
        $timeout = min(self::TIMEOUT_SECONDS, max(1, (int) config('services.ai.timeout', self::TIMEOUT_SECONDS)));
        $connectTimeout = min($timeout, max(1, (int) config('services.ai.connect_timeout', 3)));

        $endpoint = "{$baseUrl}/models/{$model}:generateContent";
        $payload = $this->buildRequestPayload($sanitizedMetrics, $maxOutputTokens, $model);

        $startedAt = hrtime(true);

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
                ->connectTimeout($connectTimeout)
                ->timeout($timeout)
                ->post($endpoint, $payload);

            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

            if (! $response->successful()) {
                Log::warning('ai.gemini.http_error', [
                    'status' => $response->status(),
                    'model' => $model,
                    'latency_ms' => $latencyMs,
                ]);

                return $this->fallbackWithReason($metrics, "http_{$response->status()}", $model, $latencyMs);
            }

            /** @var array<string, mixed> $body */
            $body = $response->json() ?? [];
            $parsed = $this->parseInsightResponse($body);

            if ($parsed === null) {
                Log::warning('ai.gemini.malformed_response', [
                    'model' => $model,
                    'latency_ms' => $latencyMs,
                ]);

                return $this->fallbackWithReason($metrics, 'malformed_response', $model, $latencyMs);
            }

            $usage = is_array($body['usageMetadata'] ?? null) ? $body['usageMetadata'] : [];
            $promptTokens = (int) ($usage['promptTokenCount'] ?? 0);
            $completionTokens = (int) ($usage['candidatesTokenCount'] ?? 0);
            $totalTokens = (int) ($usage['totalTokenCount'] ?? ($promptTokens + $completionTokens));

            Log::info('ai.gemini.insight_generated', [
                'model' => $model,
                'latency_ms' => $latencyMs,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'total_tokens' => $totalTokens,
                'daily_used' => $this->quotaGuard->usedToday(),
                'daily_limit' => $this->quotaGuard->dailyLimit(),
            ]);

            return [
                'risk_level' => $parsed['risk_level'],
                'ai_summary' => $parsed['ai_summary'],
                'recommendations' => $parsed['recommendations'],
                'is_fallback' => false,
                'meta' => [
                    'driver' => 'gemini',
                    'model' => $model,
                    'latency_ms' => $latencyMs,
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                    'total_tokens' => $totalTokens,
                    'fallback_reason' => null,
                ],
            ];
        } catch (ConnectionException $exception) {
            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            Log::warning('ai.gemini.timeout_or_connection_error', [
                'model' => $model,
                'latency_ms' => $latencyMs,
                'error' => $exception->getMessage(),
            ]);

            return $this->fallbackWithReason($metrics, 'timeout', $model, $latencyMs);
        } catch (Throwable $exception) {
            $latencyMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);
            Log::warning('ai.gemini.unexpected_error', [
                'model' => $model,
                'latency_ms' => $latencyMs,
                'error' => $exception->getMessage(),
            ]);

            return $this->fallbackWithReason($metrics, 'unexpected_error', $model, $latencyMs);
        }
    }

    /**
     * Filters metrics through an explicit allowlist so raw rows and PII never leave the server.
     *
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    private function sanitizeMetrics(array $metrics): array
    {
        $filtered = array_intersect_key($metrics, array_flip(self::ALLOWED_METRIC_KEYS));

        if (isset($filtered['unit_highlights']) && is_array($filtered['unit_highlights'])) {
            $filtered['unit_highlights'] = array_slice(
                array_values(array_map(
                    static fn (mixed $item): array => is_array($item) ? [
                        'unit' => substr((string) ($item['unit'] ?? ''), 0, 20),
                        'approved' => (int) ($item['approved'] ?? 0),
                        'total' => (int) ($item['total'] ?? 0),
                        'overload' => (int) ($item['overload'] ?? 0),
                        'clash' => (int) ($item['clash'] ?? 0),
                        'room_pct' => (int) ($item['room_pct'] ?? 0),
                    ] : [],
                    $filtered['unit_highlights'],
                )),
                0,
                5,
            );
        }

        return $filtered;
    }

    /**
     * @param  array<string, mixed>  $sanitizedMetrics
     * @return array<string, mixed>
     */
    private function buildRequestPayload(array $sanitizedMetrics, int $maxOutputTokens, string $model): array
    {
        $generationConfig = [
            'temperature' => 0.2,
            'maxOutputTokens' => $maxOutputTokens,
            'responseMimeType' => 'application/json',
            'responseSchema' => [
                'type' => 'OBJECT',
                'properties' => [
                    'risk_level' => [
                        'type' => 'STRING',
                        'enum' => [RiskLevel::Low->value, RiskLevel::Medium->value, RiskLevel::High->value],
                    ],
                    'ai_summary' => ['type' => 'STRING'],
                    'recommendations' => [
                        'type' => 'ARRAY',
                        'items' => ['type' => 'STRING'],
                    ],
                ],
                'required' => ['risk_level', 'ai_summary', 'recommendations'],
            ],
        ];

        // Avoid spending output budget on hidden thinking tokens for Gemini 2.5 models.
        if (str_contains($model, '2.5')) {
            $generationConfig['thinkingConfig'] = ['thinkingBudget' => 0];
        }

        return [
            'systemInstruction' => [
                'parts' => [[
                    'text' => 'Anda pembantu analisis akademik UMT-iTAF. Beri output JSON ringkas dalam Bahasa Melayu sahaja: '
                        .'ai_summary maksimum 2 ayat tepat berdasarkan metrik JSON (jangan reka fakta/nama), '
                        .'dan recommendations maksimum 2–3 tindakan pendek.',
                ]],
            ],
            'contents' => [[
                'role' => 'user',
                'parts' => [[
                    'text' => 'Ringkaskan metrik operasi akademik ini: '.json_encode($sanitizedMetrics, JSON_UNESCAPED_UNICODE),
                ]],
            ]],
            'generationConfig' => $generationConfig,
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{risk_level: string, ai_summary: string, recommendations: array<int, string>}|null
     */
    private function parseInsightResponse(array $body): ?array
    {
        $text = $body['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (! is_string($text) || trim($text) === '') {
            return null;
        }

        $decoded = json_decode($text, true);
        if (! is_array($decoded)) {
            return null;
        }

        $riskLevel = strtoupper(trim((string) ($decoded['risk_level'] ?? '')));
        if (! in_array($riskLevel, [RiskLevel::Low->value, RiskLevel::Medium->value, RiskLevel::High->value], true)) {
            return null;
        }

        $summary = trim((string) ($decoded['ai_summary'] ?? ''));
        if ($summary === '') {
            return null;
        }

        $rawRecs = is_array($decoded['recommendations'] ?? null) ? $decoded['recommendations'] : [];
        $recommendations = array_values(array_slice(
            array_filter(
                array_map(static fn (mixed $item): string => trim((string) $item), $rawRecs),
                static fn (string $item): bool => $item !== '',
            ),
            0,
            3,
        ));

        return [
            'risk_level' => $riskLevel,
            'ai_summary' => $summary,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * @param  array<string, mixed>  $metrics
     * @return array{
     *     risk_level: string,
     *     ai_summary: string,
     *     recommendations: array<int, string>,
     *     is_fallback: bool,
     *     meta: array{
     *         driver: string,
     *         model: string,
     *         latency_ms: int,
     *         prompt_tokens: int,
     *         completion_tokens: int,
     *         total_tokens: int,
     *         fallback_reason: ?string
     *     }
     * }
     */
    private function fallbackWithReason(array $metrics, string $reason, string $model, int $latencyMs = 0): array
    {
        $result = $this->fallback->generateExecutiveInsight($metrics);
        $result['meta'] = [
            'driver' => 'gemini_fallback',
            'model' => $model,
            'latency_ms' => $latencyMs,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0,
            'fallback_reason' => $reason,
        ];

        return $result;
    }
}
