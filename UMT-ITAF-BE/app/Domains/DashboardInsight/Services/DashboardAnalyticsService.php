<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Services;

use App\Domains\DashboardInsight\Repositories\Contracts\DashboardMetricsRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Aggregates KPI totals, charts, alerts, and compact PII-free AI payloads (UC-07, FR-DB-01).
 */
final class DashboardAnalyticsService
{
    public function __construct(
        private readonly DashboardMetricsRepositoryInterface $metricsRepository,
    ) {}

    /**
     * @return array{
     *     session: array{id: int, session_code: string, name: string, session_year: string, semester: int, is_current: bool, is_active: bool},
     *     sessions: array<int, array{id: int, session_code: string, name: string, session_year: string, semester: int, is_current: bool, is_active: bool}>,
     *     units: array<int, array{id: int, code: string, name_ms: string, name_en: ?string, unit_type: string}>,
     *     unit_id: ?int,
     *     unit_scope: string,
     *     kpis: array{approved_offerings: int, total_offerings: int, pending_offerings: int, rejected_offerings: int, approval_pct: int, clash_count: int, clash_free_pct: float, overloaded_staff_count: int, pending_room_requests: int, avg_room_utilization_pct: int},
     *     faculties: array<int, array<string, mixed>>,
     *     daily_utilization: array<int, array{day_code: string, day: string, lecture_hall: int, lab: int, seminar: int, is_weekend: bool}>,
     *     alerts: array<int, array{id: string, category: string, unit_code: string, title: string, description: string, time_label: string, href: string}>,
     *     ai_metrics_payload: array<string, mixed>,
     *     metrics_hash: string
     * }
     */
    public function buildSnapshot(?int $sessionId = null, ?int $unitId = null): array
    {
        $session = $this->metricsRepository->findSession($sessionId);
        if ($session === null) {
            throw new ModelNotFoundException('Tiada sesi akademik aktif ditemui.');
        }

        $sessions = $this->metricsRepository->listSessions();
        $units = $this->metricsRepository->listMonitoredUnits();
        $kpiYear = $this->extractKpiYear($session['session_year']);

        $faculties = $this->metricsRepository->getUnitMetrics($session['id'], $kpiYear, $unitId);
        $dailyUtilization = $this->metricsRepository->getDailyRoomUtilization($session['id'], $unitId);
        $alerts = $this->metricsRepository->getRiskAlerts($session['id'], $kpiYear, $unitId);

        $approved = 0;
        $total = 0;
        $pending = 0;
        $rejected = 0;
        $overloaded = 0;
        $clashes = 0;
        $pendingRoomRequests = 0;
        $utilSum = 0;

        foreach ($faculties as $row) {
            $approved += $row['approved_offerings'];
            $total += $row['total_offerings'];
            $pending += $row['pending_offerings'];
            $rejected += $row['rejected_offerings'];
            $overloaded += $row['overloaded_count'];
            $clashes += $row['clash_count'];
            $pendingRoomRequests += $row['pending_swaps'];
            $utilSum += $row['room_utilization_pct'];
        }

        $approvalPct = $total > 0 ? (int) round(($approved / $total) * 100) : 0;
        $clashFreePct = $total > 0 ? round(max(0.0, (($total - $clashes) / $total) * 100), 1) : 100.0;
        $avgRoomUtil = count($faculties) > 0 ? (int) round($utilSum / count($faculties)) : 0;

        $selectedUnitCode = 'ALL';
        if ($unitId !== null) {
            foreach ($units as $unit) {
                if ($unit['id'] === $unitId) {
                    $selectedUnitCode = $unit['code'];
                    break;
                }
            }
        }

        // Compact, PII-free highlight rows (top 5 active units only) to cap AI input tokens.
        $activeHighlights = array_values(array_filter(
            $faculties,
            static fn (array $row): bool => $row['total_offerings'] > 0
                || $row['overloaded_count'] > 0
                || $row['clash_count'] > 0
                || $row['pending_swaps'] > 0
                || $row['room_utilization_pct'] > 0,
        ));
        $highlights = array_map(
            static fn (array $row): array => [
                'unit' => $row['unit_code'],
                'approved' => $row['approved_offerings'],
                'total' => $row['total_offerings'],
                'overload' => $row['overloaded_count'],
                'clash' => $row['clash_count'],
                'room_pct' => $row['room_utilization_pct'],
            ],
            array_slice($activeHighlights, 0, 5),
        );

        $aiMetricsPayload = [
            'session_code' => $session['session_code'],
            'unit_scope' => $selectedUnitCode,
            'total_offerings' => $total,
            'approved_offerings' => $approved,
            'pending_offerings' => $pending,
            'rejected_offerings' => $rejected,
            'approval_pct' => $approvalPct,
            'overloaded_staff_count' => $overloaded,
            'clash_count' => $clashes,
            'pending_room_requests' => $pendingRoomRequests,
            'avg_room_utilization_pct' => $avgRoomUtil,
            'unit_highlights' => $highlights,
        ];

        $metricsHash = hash('sha256', (string) json_encode($aiMetricsPayload));

        return [
            'session' => $session,
            'sessions' => $sessions,
            'units' => $units,
            'unit_id' => $unitId,
            'unit_scope' => $selectedUnitCode,
            'kpis' => [
                'approved_offerings' => $approved,
                'total_offerings' => $total,
                'pending_offerings' => $pending,
                'rejected_offerings' => $rejected,
                'approval_pct' => $approvalPct,
                'clash_count' => $clashes,
                'clash_free_pct' => $clashFreePct,
                'overloaded_staff_count' => $overloaded,
                'pending_room_requests' => $pendingRoomRequests,
                'avg_room_utilization_pct' => $avgRoomUtil,
            ],
            'faculties' => $faculties,
            'daily_utilization' => $dailyUtilization,
            'alerts' => $alerts,
            'ai_metrics_payload' => $aiMetricsPayload,
            'metrics_hash' => $metricsHash,
        ];
    }

    private function extractKpiYear(string $sessionYear): int
    {
        if (preg_match('/(\d{4})/', $sessionYear, $matches) === 1) {
            return (int) $matches[1];
        }

        return (int) now()->format('Y');
    }
}
