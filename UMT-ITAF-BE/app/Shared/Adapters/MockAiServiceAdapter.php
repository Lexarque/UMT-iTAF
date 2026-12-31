<?php

declare(strict_types=1);

namespace App\Shared\Adapters;

use App\Shared\Adapters\Contracts\AiServiceAdapterInterface;
use App\Shared\Enums\RiskLevel;

/**
 * Deterministic mock adapter for prototype development & PHPUnit tests (NFR-08).
 */
final class MockAiServiceAdapter implements AiServiceAdapterInterface
{
    public function generateExecutiveInsight(array $metrics): array
    {
        $overloaded = (int) ($metrics['overloaded_staff_count'] ?? 0);
        $clashes = (int) ($metrics['clash_count'] ?? 0);

        $riskLevel = match (true) {
            $clashes > 0 || $overloaded >= 3 => RiskLevel::High->value,
            $overloaded > 0 => RiskLevel::Medium->value,
            default => RiskLevel::Low->value,
        };

        return [
            'risk_level' => $riskLevel,
            'ai_summary' => 'Rumusan peraturan tempatan (sandaran): '
                ."{$overloaded} pensyarah melebihi had jam asas dan {$clashes} pertembungan jadual dikesan.",
            'recommendations' => [
                'Semak semula agihan jam pengajaran bagi kursus dengan beban tinggi.',
                'Pastikan bilik gantian mematuhi kapasiti pelajar sebelum kelulusan.',
            ],
            'is_fallback' => true,
            'meta' => [
                'driver' => 'mock',
                'model' => 'rule-based-fallback',
                'latency_ms' => 0,
                'prompt_tokens' => 0,
                'completion_tokens' => 0,
                'total_tokens' => 0,
                'fallback_reason' => 'mock_adapter',
            ],
        ];
    }
}
