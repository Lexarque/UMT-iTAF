<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Repositories\Contracts;

use App\Domains\DashboardInsight\Models\ExecutiveInsight;
use Illuminate\Support\Collection;

interface ExecutiveInsightRepositoryInterface
{
    public function latestForScope(int $sessionId, ?int $unitId, string $roleScope): ?ExecutiveInsight;

    /**
     * @param  array{
     *     academic_session_id: int,
     *     unit_id: ?int,
     *     role_scope: string,
     *     risk_level: string,
     *     ai_summary: string,
     *     recommendations: array<int, string>,
     *     is_fallback: bool
     * }  $data
     */
    public function createInsight(array $data): ExecutiveInsight;

    /**
     * @return Collection<int, ExecutiveInsight>
     */
    public function recentForScope(int $sessionId, ?int $unitId, int $limit = 5): Collection;
}
