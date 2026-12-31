<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Repositories\Contracts;

interface DashboardMetricsRepositoryInterface
{
    /**
     * @return array<int, array{id: int, session_code: string, name: string, session_year: string, semester: int, is_current: bool, is_active: bool}>
     */
    public function listSessions(): array;

    /**
     * @return array{id: int, session_code: string, name: string, session_year: string, semester: int, is_current: bool, is_active: bool}|null
     */
    public function findSession(?int $sessionId): ?array;

    /**
     * @return array<int, array{id: int, code: string, name_ms: string, name_en: ?string, unit_type: string}>
     */
    public function listMonitoredUnits(): array;

    /**
     * @return array<int, array{
     *     unit_id: int,
     *     unit_code: string,
     *     unit_name_ms: string,
     *     approved_offerings: int,
     *     total_offerings: int,
     *     pending_offerings: int,
     *     rejected_offerings: int,
     *     avg_load_hours: float,
     *     overloaded_count: int,
     *     clash_count: int,
     *     pending_swaps: int,
     *     room_utilization_pct: int,
     *     status: string
     * }>
     */
    public function getUnitMetrics(int $sessionId, int $kpiYear, ?int $unitId = null): array;

    /**
     * @return array<int, array{day_code: string, day: string, lecture_hall: int, lab: int, seminar: int, is_weekend: bool}>
     */
    public function getDailyRoomUtilization(int $sessionId, ?int $unitId = null): array;

    /**
     * @return array<int, array{id: string, category: string, unit_code: string, title: string, description: string, time_label: string, href: string}>
     */
    public function getRiskAlerts(int $sessionId, int $kpiYear, ?int $unitId = null): array;
}
