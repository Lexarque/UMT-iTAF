<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Shared\Adapters\Gemini\AiQuotaGuard;
use App\Shared\Adapters\Gemini\GeminiAiServiceAdapter;
use App\Shared\Adapters\MockAiServiceAdapter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GeminiAiServiceAdapterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        config([
            'services.ai.enabled' => true,
            'services.ai.driver' => 'gemini',
            'services.ai.url' => 'https://generativelanguage.googleapis.com/v1beta',
            'services.ai.model' => 'gemini-2.5-flash-lite',
            'services.ai.key' => 'test-dummy-key',
            'services.ai.timeout' => 10,
            'services.ai.connect_timeout' => 3,
            'services.ai.max_output_tokens' => 300,
            'services.ai.daily_limit' => 2,
        ]);
    }

    public function test_returns_parsed_insight_with_header_auth_token_cap_and_pii_filtering(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'risk_level' => 'MEDIUM',
                                'ai_summary' => '2 daripada 3 penawaran diluluskan.',
                                'recommendations' => [
                                    'Semak 1 penawaran tertunggak.',
                                    'Imbangkan beban makmal.',
                                ],
                            ]),
                        ]],
                    ],
                ]],
                'usageMetadata' => [
                    'promptTokenCount' => 180,
                    'candidatesTokenCount' => 60,
                    'totalTokenCount' => 240,
                ],
            ], 200),
        ]);

        $adapter = new GeminiAiServiceAdapter(new MockAiServiceAdapter, new AiQuotaGuard);
        $result = $adapter->generateExecutiveInsight([
            'session_code' => 'I202627-I',
            'total_offerings' => 3,
            'approved_offerings' => 2,
            'overloaded_staff_count' => 1,
            'clash_count' => 0,
            'secret_staff_email' => 'do-not-send@example.umt.edu.my',
        ]);

        $this->assertFalse($result['is_fallback']);
        $this->assertSame('MEDIUM', $result['risk_level']);
        $this->assertSame(240, $result['meta']['total_tokens']);
        $this->assertCount(2, $result['recommendations']);

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();
            $prompt = (string) ($body['contents'][0]['parts'][0]['text'] ?? '');

            return $request->hasHeader('x-goog-api-key', 'test-dummy-key')
                && ! str_contains($request->url(), 'test-dummy-key')
                && ! str_contains($prompt, 'do-not-send@example.umt.edu.my')
                && ($body['generationConfig']['maxOutputTokens'] ?? null) === 300
                && ($body['generationConfig']['thinkingConfig']['thinkingBudget'] ?? null) === 0;
        });
    }

    public function test_falls_back_immediately_on_timeout_without_retry(): void
    {
        $callCount = 0;

        Http::fake([
            'generativelanguage.googleapis.com/*' => static function () use (&$callCount): never {
                $callCount++;
                throw new ConnectionException('cURL error 28: Operation timed out');
            },
        ]);

        $adapter = new GeminiAiServiceAdapter(new MockAiServiceAdapter, new AiQuotaGuard);
        $result = $adapter->generateExecutiveInsight([
            'overloaded_staff_count' => 3,
            'clash_count' => 1,
        ]);

        $this->assertTrue($result['is_fallback']);
        $this->assertSame('HIGH', $result['risk_level']);
        $this->assertSame('timeout', $result['meta']['fallback_reason']);
        $this->assertSame(1, $callCount);
    }

    public function test_enforces_daily_limit_before_calling_external_api(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [[
                            'text' => json_encode([
                                'risk_level' => 'LOW',
                                'ai_summary' => 'Semua stabil.',
                                'recommendations' => ['Teruskan pemantauan.'],
                            ]),
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $guard = new AiQuotaGuard;
        $adapter = new GeminiAiServiceAdapter(new MockAiServiceAdapter, $guard);

        $first = $adapter->generateExecutiveInsight(['overloaded_staff_count' => 0]);
        $second = $adapter->generateExecutiveInsight(['overloaded_staff_count' => 0]);
        $third = $adapter->generateExecutiveInsight(['overloaded_staff_count' => 0]);

        $this->assertFalse($first['is_fallback']);
        $this->assertFalse($second['is_fallback']);
        $this->assertTrue($third['is_fallback']);
        $this->assertSame('daily_limit_reached', $third['meta']['fallback_reason']);
        Http::assertSentCount(2);
    }

    public function test_falls_back_when_disabled(): void
    {
        Http::fake();
        config(['services.ai.enabled' => false]);

        $adapter = new GeminiAiServiceAdapter(new MockAiServiceAdapter, new AiQuotaGuard);
        $result = $adapter->generateExecutiveInsight(['overloaded_staff_count' => 1]);

        $this->assertTrue($result['is_fallback']);
        $this->assertSame('disabled_or_missing_key', $result['meta']['fallback_reason']);
        Http::assertNothingSent();
    }
}
