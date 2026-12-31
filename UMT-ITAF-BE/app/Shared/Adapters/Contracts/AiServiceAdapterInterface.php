<?php

declare(strict_types=1);

namespace App\Shared\Adapters\Contracts;

/**
 * External AI Service adapter contract (UC-07, FR-AI-01, NFR-08).
 * Implementations must enforce a 10-second fail-fast timeout and fall back cleanly.
 */
interface AiServiceAdapterInterface
{
    public const TIMEOUT_SECONDS = 10;

    /**
     * @param  array<string, mixed>  $metrics
     * @return array{
     *     risk_level: string,
     *     ai_summary: string,
     *     recommendations: array<int, string>,
     *     is_fallback: bool,
     *     meta?: array{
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
    public function generateExecutiveInsight(array $metrics): array;
}
