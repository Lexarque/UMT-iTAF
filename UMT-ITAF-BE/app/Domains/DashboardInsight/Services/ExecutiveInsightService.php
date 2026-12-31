<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Services;

use App\Domains\DashboardInsight\Models\ExecutiveInsight;
use App\Domains\DashboardInsight\Repositories\Contracts\ExecutiveInsightRepositoryInterface;
use App\Shared\Adapters\Contracts\AiServiceAdapterInterface;
use App\Shared\Adapters\Gemini\AiQuotaGuard;
use App\Shared\Enums\AuditAction;
use App\Shared\Services\AuditLogService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Coordinates cached AI executive insight generation & rule-based fallback (UC-07, FR-AI-01, NFR-08).
 */
final class ExecutiveInsightService
{
    public function __construct(
        private readonly DashboardAnalyticsService $analyticsService,
        private readonly ExecutiveInsightRepositoryInterface $insightRepository,
        private readonly AiServiceAdapterInterface $aiAdapter,
        private readonly AiQuotaGuard $quotaGuard,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function latestForScope(int $sessionId, ?int $unitId, string $roleScope = 'DEAN'): ?ExecutiveInsight
    {
        return $this->insightRepository->latestForScope($sessionId, $unitId, $roleScope);
    }

    /**
     * Generates a fresh executive insight or returns a recent cached row when metrics are unchanged.
     *
     * @return array{
     *     insight: ExecutiveInsight,
     *     was_cached: bool,
     *     meta: array{
     *         driver: string,
     *         model: string,
     *         latency_ms: int,
     *         prompt_tokens: int,
     *         completion_tokens: int,
     *         total_tokens: int,
     *         fallback_reason: ?string
     *     },
     *     quota: array{enabled: bool, driver: string, model: string, daily_used: int, daily_limit: int, daily_remaining: int, max_output_tokens: int, cache_ttl_minutes: int}
     * }
     */
    public function generate(
        ?int $sessionId = null,
        ?int $unitId = null,
        string $roleScope = 'DEAN',
        ?int $actorId = null,
        ?string $ipAddress = null,
    ): array {
        $snapshot = $this->analyticsService->buildSnapshot($sessionId, $unitId);
        $resolvedSessionId = $snapshot['session']['id'];
        $metricsHash = $snapshot['metrics_hash'];
        $normalizedRole = strtoupper(trim($roleScope)) ?: 'DEAN';

        $hashCacheKey = $this->metricsHashCacheKey($resolvedSessionId, $unitId, $normalizedRole);
        $cachedEntry = Cache::get($hashCacheKey);
        $existing = $this->insightRepository->latestForScope($resolvedSessionId, $unitId, $normalizedRole);

        // Reuse the latest non-fallback insight if the aggregated metrics haven't changed.
        if (
            $existing !== null
            && ! $existing->is_fallback
            && is_array($cachedEntry)
            && ($cachedEntry['hash'] ?? null) === $metricsHash
        ) {
            return [
                'insight' => $existing,
                'was_cached' => true,
                'meta' => [
                    'driver' => 'cache',
                    'model' => (string) ($cachedEntry['model'] ?? config('services.ai.model', 'gemini-flash-lite-latest')),
                    'latency_ms' => 0,
                    'prompt_tokens' => 0,
                    'completion_tokens' => 0,
                    'total_tokens' => 0,
                    'fallback_reason' => null,
                ],
                'quota' => $this->quotaGuard->status(),
            ];
        }

        $aiResult = $this->aiAdapter->generateExecutiveInsight($snapshot['ai_metrics_payload']);
        $meta = $aiResult['meta'] ?? [
            'driver' => $aiResult['is_fallback'] ? 'mock' : 'external',
            'model' => (string) config('services.ai.model', 'gemini-flash-lite-latest'),
            'latency_ms' => 0,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0,
            'fallback_reason' => $aiResult['is_fallback'] ? 'fallback' : null,
        ];

        /** @var ExecutiveInsight $insight */
        $insight = DB::transaction(function () use (
            $resolvedSessionId,
            $unitId,
            $normalizedRole,
            $aiResult,
            $actorId,
            $ipAddress,
            $meta,
        ): ExecutiveInsight {
            $created = $this->insightRepository->createInsight([
                'academic_session_id' => $resolvedSessionId,
                'unit_id' => $unitId,
                'role_scope' => $normalizedRole,
                'risk_level' => $aiResult['risk_level'],
                'ai_summary' => $aiResult['ai_summary'],
                'recommendations' => $aiResult['recommendations'],
                'is_fallback' => $aiResult['is_fallback'],
            ]);

            $this->auditLogService->record(
                userId: $actorId,
                action: AuditAction::Create,
                entityType: 'executive_insights',
                entityId: (int) $created->id,
                newValues: [
                    'academic_session_id' => $resolvedSessionId,
                    'unit_id' => $unitId,
                    'role_scope' => $normalizedRole,
                    'risk_level' => $aiResult['risk_level'],
                    'is_fallback' => $aiResult['is_fallback'],
                    'driver' => $meta['driver'],
                    'total_tokens' => $meta['total_tokens'],
                ],
                ipAddress: $ipAddress,
            );

            return $created;
        });

        // Cache only real AI results so a transient failure won't pin fallback output for an hour.
        if (! $insight->is_fallback) {
            $ttlMinutes = max(1, (int) config('services.ai.cache_ttl_minutes', 60));
            Cache::put(
                $hashCacheKey,
                [
                    'hash' => $metricsHash,
                    'insight_id' => $insight->id,
                    'model' => $meta['model'],
                ],
                now()->addMinutes($ttlMinutes),
            );
        }

        return [
            'insight' => $insight,
            'was_cached' => false,
            'meta' => $meta,
            'quota' => $this->quotaGuard->status(),
        ];
    }

    private function metricsHashCacheKey(int $sessionId, ?int $unitId, string $roleScope): string
    {
        $unitKey = $unitId !== null ? (string) $unitId : 'all';

        return "ai:insight:hash:{$sessionId}:{$unitKey}:{$roleScope}";
    }
}
