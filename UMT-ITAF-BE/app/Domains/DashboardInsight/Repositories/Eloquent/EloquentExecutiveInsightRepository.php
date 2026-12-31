<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Repositories\Eloquent;

use App\Domains\DashboardInsight\Models\ExecutiveInsight;
use App\Domains\DashboardInsight\Repositories\Contracts\ExecutiveInsightRepositoryInterface;
use Illuminate\Support\Collection;

final class EloquentExecutiveInsightRepository implements ExecutiveInsightRepositoryInterface
{
    public function latestForScope(int $sessionId, ?int $unitId, string $roleScope): ?ExecutiveInsight
    {
        return ExecutiveInsight::query()
            ->where('academic_session_id', $sessionId)
            ->when(
                $unitId !== null,
                static fn ($query) => $query->where('unit_id', $unitId),
                static fn ($query) => $query->whereNull('unit_id'),
            )
            ->where('role_scope', $roleScope)
            ->orderByDesc('generated_at')
            ->orderByDesc('id')
            ->first();
    }

    public function createInsight(array $data): ExecutiveInsight
    {
        return ExecutiveInsight::query()->create([
            'academic_session_id' => $data['academic_session_id'],
            'unit_id' => $data['unit_id'],
            'role_scope' => $data['role_scope'],
            'risk_level' => $data['risk_level'],
            'ai_summary' => $data['ai_summary'],
            'recommendations' => $data['recommendations'],
            'is_fallback' => $data['is_fallback'],
            'generated_at' => now(),
        ]);
    }

    public function recentForScope(int $sessionId, ?int $unitId, int $limit = 5): Collection
    {
        return ExecutiveInsight::query()
            ->where('academic_session_id', $sessionId)
            ->when(
                $unitId !== null,
                static fn ($query) => $query->where('unit_id', $unitId),
                static fn ($query) => $query->whereNull('unit_id'),
            )
            ->orderByDesc('generated_at')
            ->orderByDesc('id')
            ->limit(max(1, min($limit, 20)))
            ->get();
    }
}
