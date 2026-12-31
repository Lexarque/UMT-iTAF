<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Services;

use App\Domains\DashboardInsight\Resources\ExecutiveInsightResource;
use App\Shared\Adapters\Gemini\AiQuotaGuard;

/**
 * Unified master dashboard facade for all domains and role scopes (UC-07, FR-DB-01, FR-AI-01).
 *
 * Replaces the legacy monolithic ExecutiveDashboardService while keeping clean DDD
 * delegation underneath: DashboardAnalyticsService (SQL aggregates) and
 * ExecutiveInsightService (token-guarded AI insights + NFR-08 fallback).
 *
 * Any domain controller may inject DashboardService to read scoped KPIs, role-tailored
 * dashboard view models, or cached AI executive summaries.
 */
final class DashboardService
{
    /** @var array<string, array{title_ms: string, focus_ms: string}> */
    private const ROLE_SCOPES = [
        'ADMIN' => [
            'title_ms' => 'Papan Pemuka Pentadbir Sistem',
            'focus_ms' => 'Pemantauan keseluruhan universiti, integrasi API, dan kawalan akses.',
        ],
        'DEAN' => [
            'title_ms' => 'Papan Pemuka Pengurusan Tertinggi & Dekan',
            'focus_ms' => 'Prestasi penawaran, beban staf, penggunaan bilik, dan risiko fakulti.',
        ],
        'PROGRAMME_HEAD' => [
            'title_ms' => 'Papan Pemuka Ketua Program',
            'focus_ms' => 'Status penawaran kursus, ramalan permintaan, dan kesediaan jadual program.',
        ],
        'PPPA' => [
            'title_ms' => 'Papan Pemuka Akademik (PPPA)',
            'focus_ms' => 'Baris gilir kelulusan penawaran kursus dan penerbitan surat pelantikan.',
        ],
        'PPH' => [
            'title_ms' => 'Papan Pemuka Fasiliti (PPH / PPPL)',
            'focus_ms' => 'Penggunaan dewan kuliah/makmal dan kelulusan tempahan/penukaran bilik.',
        ],
        'PENDAFTAR' => [
            'title_ms' => 'Papan Pemuka Pendaftar',
            'focus_ms' => 'Pengesahan beban pengajaran staf, KPI tahunan, dan pematuhan jam asas.',
        ],
        'LECTURER' => [
            'title_ms' => 'Papan Pemuka Pensyarah',
            'focus_ms' => 'Ringkasan beban mengajar, jadual peribadi, dan status surat pelantikan.',
        ],
    ];

    public function __construct(
        private readonly DashboardAnalyticsService $analyticsService,
        private readonly ExecutiveInsightService $insightService,
        private readonly AiQuotaGuard $quotaGuard,
    ) {}

    /**
     * One-size-fits-all dashboard view model for any role or domain.
     * Costs 0 AI tokens (reads only the latest persisted executive_insights row).
     *
     * @return array<string, mixed>
     */
    public function viewModel(?int $sessionId = null, ?int $unitId = null, string $roleScope = 'DEAN'): array
    {
        $normalizedRole = $this->normalizeRoleScope($roleScope);
        $roleMeta = self::ROLE_SCOPES[$normalizedRole];

        $snapshot = $this->analyticsService->buildSnapshot($sessionId, $unitId);
        $latestInsight = $this->insightService->latestForScope(
            sessionId: $snapshot['session']['id'],
            unitId: $unitId,
            roleScope: $normalizedRole,
        );

        return [
            'role_scope' => $normalizedRole,
            'role_title_ms' => $roleMeta['title_ms'],
            'role_focus_ms' => $roleMeta['focus_ms'],
            'session' => $snapshot['session'],
            'sessions' => $snapshot['sessions'],
            'units' => $snapshot['units'],
            'unit_id' => $snapshot['unit_id'],
            'unit_scope' => $snapshot['unit_scope'],
            'kpis' => $snapshot['kpis'],
            'faculties' => $snapshot['faculties'],
            'daily_utilization' => $snapshot['daily_utilization'],
            'alerts' => $this->filterAlertsForRole($snapshot['alerts'], $normalizedRole),
            'insight' => $latestInsight !== null
                ? (new ExecutiveInsightResource($latestInsight))->resolve()
                : null,
            'ai_quota' => $this->quotaGuard->status(),
        ];
    }

    /**
     * Single entry point to refresh/generate a cached AI insight for any role scope.
     *
     * @return array<string, mixed>
     */
    public function refreshInsight(
        ?int $sessionId = null,
        ?int $unitId = null,
        string $roleScope = 'DEAN',
        ?int $actorId = null,
        ?string $ipAddress = null,
    ): array {
        $normalizedRole = $this->normalizeRoleScope($roleScope);

        $result = $this->insightService->generate(
            sessionId: $sessionId,
            unitId: $unitId,
            roleScope: $normalizedRole,
            actorId: $actorId,
            ipAddress: $ipAddress,
        );

        return [
            'insight' => (new ExecutiveInsightResource($result['insight']))->resolve(),
            'was_cached' => $result['was_cached'],
            'meta' => $result['meta'],
            'ai_quota' => $result['quota'],
        ];
    }

    /**
     * Lightweight KPI helper for reuse by other domains (CourseOffering, RoomBooking, etc.).
     *
     * @return array{approved_offerings: int, total_offerings: int, pending_offerings: int, rejected_offerings: int, approval_pct: int, clash_count: int, clash_free_pct: float, overloaded_staff_count: int, pending_room_requests: int, avg_room_utilization_pct: int}
     */
    public function kpisOnly(?int $sessionId = null, ?int $unitId = null): array
    {
        return $this->analyticsService->buildSnapshot($sessionId, $unitId)['kpis'];
    }

    /**
     * @return list<string>
     */
    public function availableRoleScopes(): array
    {
        return array_keys(self::ROLE_SCOPES);
    }

    private function normalizeRoleScope(string $roleScope): string
    {
        $upper = strtoupper(trim($roleScope));

        return array_key_exists($upper, self::ROLE_SCOPES) ? $upper : 'DEAN';
    }

    /**
     * Keeps high-signal alerts per role while ADMIN & DEAN see every category.
     *
     * @param  array<int, array{id: string, category: string, unit_code: string, title: string, description: string, time_label: string, href: string}>  $alerts
     * @return array<int, array{id: string, category: string, unit_code: string, title: string, description: string, time_label: string, href: string}>
     */
    private function filterAlertsForRole(array $alerts, string $roleScope): array
    {
        $allowedCategories = match ($roleScope) {
            'PPPA' => ['APPROVAL', 'CLASH'],
            'PPH' => ['SWAP', 'CLASH'],
            'PENDAFTAR' => ['WORKLOAD'],
            'PROGRAMME_HEAD' => ['APPROVAL', 'CLASH', 'WORKLOAD'],
            'LECTURER' => ['CLASH', 'SWAP'],
            default => null,
        };

        if ($allowedCategories === null) {
            return $alerts;
        }

        return array_values(array_filter(
            $alerts,
            static fn (array $alert): bool => in_array($alert['category'], $allowedCategories, true),
        ));
    }
}
