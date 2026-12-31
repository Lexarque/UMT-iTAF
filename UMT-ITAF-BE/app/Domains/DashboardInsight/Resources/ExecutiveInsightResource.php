<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Resources;

use App\Domains\DashboardInsight\Models\ExecutiveInsight;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ExecutiveInsight
 */
final class ExecutiveInsightResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'academic_session_id' => (int) $this->academic_session_id,
            'unit_id' => $this->unit_id !== null ? (int) $this->unit_id : null,
            'role_scope' => (string) $this->role_scope,
            'risk_level' => (string) $this->risk_level,
            'ai_summary' => (string) $this->ai_summary,
            'recommendations' => is_array($this->recommendations) ? array_values($this->recommendations) : [],
            'is_fallback' => (bool) $this->is_fallback,
            'generated_at' => $this->generated_at?->toIso8601String(),
        ];
    }
}
