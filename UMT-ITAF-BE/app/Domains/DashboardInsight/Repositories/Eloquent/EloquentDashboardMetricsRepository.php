<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Repositories\Eloquent;

use App\Domains\DashboardInsight\Repositories\Contracts\DashboardMetricsRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Aggregated SQL metrics reader for DashboardInsight (UC-07, FR-DB-01).
 * Uses portable query-builder code compatible with PostgreSQL 16+ and SQLite tests.
 */
final class EloquentDashboardMetricsRepository implements DashboardMetricsRepositoryInterface
{
    private const OVERLOAD_THRESHOLD_HOURS = 18.0;

    private const DAILY_OPERATING_HOURS = 10.0;

    /** @var array<string, array{label: string, weekend: bool}> */
    private const DAY_META = [
        'SUN' => ['label' => 'Ahad', 'weekend' => false],
        'MON' => ['label' => 'Isnin', 'weekend' => false],
        'TUE' => ['label' => 'Selasa', 'weekend' => false],
        'WED' => ['label' => 'Rabu', 'weekend' => false],
        'THU' => ['label' => 'Khamis', 'weekend' => false],
        'FRI' => ['label' => 'Jumaat*', 'weekend' => true],
        'SAT' => ['label' => 'Sabtu*', 'weekend' => true],
    ];

    public function listSessions(): array
    {
        return DB::table('academic_sessions')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->orderByDesc('is_current')
            ->orderByDesc('session_year')
            ->orderBy('session_code')
            ->get(['id', 'session_code', 'name', 'session_year', 'semester', 'is_current', 'is_active'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'session_code' => (string) $row->session_code,
                'name' => (string) $row->name,
                'session_year' => (string) $row->session_year,
                'semester' => (int) (is_numeric($row->semester) ? $row->semester : 1),
                'is_current' => (bool) $row->is_current,
                'is_active' => (bool) $row->is_active,
            ])
            ->values()
            ->all();
    }

    public function findSession(?int $sessionId): ?array
    {
        $query = DB::table('academic_sessions')->whereNull('deleted_at');

        if ($sessionId !== null) {
            $row = $query->where('id', $sessionId)
                ->first(['id', 'session_code', 'name', 'session_year', 'semester', 'is_current', 'is_active']);
        } else {
            $row = $query->where('is_active', true)
                ->orderByDesc('is_current')
                ->orderByDesc('session_year')
                ->orderByDesc('id')
                ->first(['id', 'session_code', 'name', 'session_year', 'semester', 'is_current', 'is_active']);
        }

        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row->id,
            'session_code' => (string) $row->session_code,
            'name' => (string) $row->name,
            'session_year' => (string) $row->session_year,
            'semester' => (int) (is_numeric($row->semester) ? $row->semester : 1),
            'is_current' => (bool) $row->is_current,
            'is_active' => (bool) $row->is_active,
        ];
    }

    public function listMonitoredUnits(): array
    {
        return DB::table('academic_units')
            ->whereNull('deleted_at')
            ->whereIn('unit_type', ['FACULTY', 'CENTRE'])
            ->where('is_active', true)
            ->orderBy('unit_type')
            ->orderBy('code')
            ->get(['id', 'code', 'name_ms', 'name_en', 'unit_type'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'code' => (string) $row->code,
                'name_ms' => (string) $row->name_ms,
                'name_en' => $row->name_en !== null ? (string) $row->name_en : null,
                'unit_type' => (string) $row->unit_type,
            ])
            ->values()
            ->all();
    }

    public function getUnitMetrics(int $sessionId, int $kpiYear, ?int $unitId = null): array
    {
        $unitsQuery = DB::table('academic_units')
            ->whereNull('deleted_at')
            ->whereIn('unit_type', ['FACULTY', 'CENTRE'])
            ->where('is_active', true)
            ->orderBy('unit_type')
            ->orderBy('code');

        if ($unitId !== null) {
            $unitsQuery->where('id', $unitId);
        }

        $units = $unitsQuery->get(['id', 'code', 'name_ms']);
        if ($units->isEmpty()) {
            return [];
        }

        $unitIds = $units->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $offerings = DB::table('course_offerings')
            ->whereNull('deleted_at')
            ->where('academic_session_id', $sessionId)
            ->whereIn('unit_id', $unitIds)
            ->get(['id', 'unit_id', 'status']);

        $offeringsByUnit = [];
        $offeringUnitMap = [];
        foreach ($offerings as $row) {
            $uId = (int) $row->unit_id;
            $offeringUnitMap[(int) $row->id] = $uId;
            $offeringsByUnit[$uId] ??= ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0];
            $offeringsByUnit[$uId]['total']++;
            $status = strtoupper((string) $row->status);
            if ($status === 'APPROVED') {
                $offeringsByUnit[$uId]['approved']++;
            } elseif ($status === 'SUBMITTED' || $status === 'DRAFT') {
                $offeringsByUnit[$uId]['pending']++;
            } elseif ($status === 'REJECTED') {
                $offeringsByUnit[$uId]['rejected']++;
            }
        }

        $kpis = DB::table('staff_kpis')
            ->join('staff_profiles', 'staff_kpis.staff_profile_id', '=', 'staff_profiles.id')
            ->where('staff_kpis.kpi_year', $kpiYear)
            ->whereIn('staff_profiles.unit_id', $unitIds)
            ->get(['staff_profiles.unit_id', 'staff_kpis.total_teaching_hours']);

        $workloadByUnit = [];
        foreach ($kpis as $row) {
            $uId = (int) $row->unit_id;
            $hours = (float) $row->total_teaching_hours;
            $workloadByUnit[$uId] ??= ['sum' => 0.0, 'count' => 0, 'overloaded' => 0];
            $workloadByUnit[$uId]['sum'] += $hours;
            $workloadByUnit[$uId]['count']++;
            if ($hours > self::OVERLOAD_THRESHOLD_HOURS) {
                $workloadByUnit[$uId]['overloaded']++;
            }
        }

        $rooms = DB::table('rooms')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->get(['id', 'owner_unit_id']);

        $roomCountByUnit = [];
        $roomOwnerMap = [];
        foreach ($rooms as $room) {
            $ownerId = (int) $room->owner_unit_id;
            $roomOwnerMap[(int) $room->id] = $ownerId;
            $roomCountByUnit[$ownerId] = ($roomCountByUnit[$ownerId] ?? 0) + 1;
        }

        $entries = DB::table('timetable_entries')
            ->where('academic_session_id', $sessionId)
            ->get(['id', 'course_offering_id', 'room_id', 'day_of_week', 'start_time', 'end_time', 'conflict_note']);

        $clashesByUnit = [];
        $scheduledHoursByUnit = [];
        $slotsByRoomDay = [];
        foreach ($entries as $entry) {
            $offeringUnit = $offeringUnitMap[(int) $entry->course_offering_id] ?? null;
            $duration = $this->durationInHours((string) $entry->start_time, (string) $entry->end_time);

            if ($entry->room_id !== null) {
                $ownerUnit = $roomOwnerMap[(int) $entry->room_id] ?? $offeringUnit;
                if ($ownerUnit !== null) {
                    $scheduledHoursByUnit[$ownerUnit] = ($scheduledHoursByUnit[$ownerUnit] ?? 0.0) + $duration;
                }

                $slotKey = $entry->room_id.'|'.strtoupper((string) $entry->day_of_week);
                $slotsByRoomDay[$slotKey][] = [
                    'start' => (string) $entry->start_time,
                    'end' => (string) $entry->end_time,
                    'unit_id' => $offeringUnit ?? $ownerUnit,
                ];
            }

            if ($entry->conflict_note !== null && trim((string) $entry->conflict_note) !== '' && $offeringUnit !== null) {
                $clashesByUnit[$offeringUnit] = ($clashesByUnit[$offeringUnit] ?? 0) + 1;
            }
        }

        foreach ($slotsByRoomDay as $slotList) {
            $count = count($slotList);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if ($slotList[$i]['start'] < $slotList[$j]['end'] && $slotList[$j]['start'] < $slotList[$i]['end']) {
                        $affectedUnit = $slotList[$i]['unit_id'] ?? $slotList[$j]['unit_id'];
                        if ($affectedUnit !== null) {
                            $clashesByUnit[$affectedUnit] = ($clashesByUnit[$affectedUnit] ?? 0) + 1;
                        }
                    }
                }
            }
        }

        $pendingRequests = DB::table('room_requests')
            ->join('rooms', 'room_requests.room_id', '=', 'rooms.id')
            ->whereIn('room_requests.status', ['DRAFT', 'SUBMITTED'])
            ->get(['rooms.owner_unit_id']);

        $pendingSwapsByUnit = [];
        foreach ($pendingRequests as $req) {
            $ownerId = (int) $req->owner_unit_id;
            $pendingSwapsByUnit[$ownerId] = ($pendingSwapsByUnit[$ownerId] ?? 0) + 1;
        }

        $rows = [];
        foreach ($units as $unit) {
            $uId = (int) $unit->id;
            $off = $offeringsByUnit[$uId] ?? ['total' => 0, 'approved' => 0, 'pending' => 0, 'rejected' => 0];
            $work = $workloadByUnit[$uId] ?? ['sum' => 0.0, 'count' => 0, 'overloaded' => 0];
            $avgLoad = $work['count'] > 0 ? round($work['sum'] / $work['count'], 1) : 0.0;
            $clashes = $clashesByUnit[$uId] ?? 0;
            $swaps = $pendingSwapsByUnit[$uId] ?? 0;
            $roomCount = $roomCountByUnit[$uId] ?? 0;
            $availableHours = $roomCount * 5 * self::DAILY_OPERATING_HOURS;
            $utilPct = $availableHours > 0
                ? (int) min(100, round((($scheduledHoursByUnit[$uId] ?? 0.0) / $availableHours) * 100))
                : 0;

            $status = match (true) {
                $work['overloaded'] > 0 || $clashes > 0 => 'OVERLOAD',
                $off['pending'] > 0 || $swaps > 0 => 'PENDING',
                default => 'HEALTHY',
            };

            $rows[] = [
                'unit_id' => $uId,
                'unit_code' => (string) $unit->code,
                'unit_name_ms' => (string) $unit->name_ms,
                'approved_offerings' => $off['approved'],
                'total_offerings' => $off['total'],
                'pending_offerings' => $off['pending'],
                'rejected_offerings' => $off['rejected'],
                'avg_load_hours' => $avgLoad,
                'overloaded_count' => $work['overloaded'],
                'clash_count' => $clashes,
                'pending_swaps' => $swaps,
                'room_utilization_pct' => $utilPct,
                'status' => $status,
            ];
        }

        return $rows;
    }

    public function getDailyRoomUtilization(int $sessionId, ?int $unitId = null): array
    {
        $roomsQuery = DB::table('rooms')
            ->whereNull('deleted_at')
            ->where('is_active', true);

        if ($unitId !== null) {
            $roomsQuery->where('owner_unit_id', $unitId);
        }

        $rooms = $roomsQuery->get(['id', 'room_type']);
        $roomTypeMap = [];
        $roomTypeCounts = ['LECTURE_HALL' => 0, 'LAB' => 0, 'SEMINAR' => 0];

        foreach ($rooms as $room) {
            $bucket = $this->roomTypeBucket((string) $room->room_type);
            $roomTypeMap[(int) $room->id] = $bucket;
            $roomTypeCounts[$bucket]++;
        }

        $hoursByDayBucket = [];
        foreach (array_keys(self::DAY_META) as $dayCode) {
            $hoursByDayBucket[$dayCode] = ['LECTURE_HALL' => 0.0, 'LAB' => 0.0, 'SEMINAR' => 0.0];
        }

        $entries = DB::table('timetable_entries')
            ->where('academic_session_id', $sessionId)
            ->whereNotNull('room_id')
            ->get(['room_id', 'day_of_week', 'start_time', 'end_time']);

        foreach ($entries as $entry) {
            $roomId = (int) $entry->room_id;
            if (! isset($roomTypeMap[$roomId])) {
                continue;
            }
            $dayCode = strtoupper(trim((string) $entry->day_of_week));
            if (! isset($hoursByDayBucket[$dayCode])) {
                continue;
            }
            $bucket = $roomTypeMap[$roomId];
            $hoursByDayBucket[$dayCode][$bucket] += $this->durationInHours((string) $entry->start_time, (string) $entry->end_time);
        }

        $points = [];
        foreach (self::DAY_META as $dayCode => $meta) {
            $points[] = [
                'day_code' => $dayCode,
                'day' => $meta['label'],
                'lecture_hall' => $this->toPercent($hoursByDayBucket[$dayCode]['LECTURE_HALL'], $roomTypeCounts['LECTURE_HALL']),
                'lab' => $this->toPercent($hoursByDayBucket[$dayCode]['LAB'], $roomTypeCounts['LAB']),
                'seminar' => $this->toPercent($hoursByDayBucket[$dayCode]['SEMINAR'], $roomTypeCounts['SEMINAR']),
                'is_weekend' => $meta['weekend'],
            ];
        }

        return $points;
    }

    public function getRiskAlerts(int $sessionId, int $kpiYear, ?int $unitId = null): array
    {
        $alerts = [];
        $unitMetrics = $this->getUnitMetrics($sessionId, $kpiYear, $unitId);

        foreach ($unitMetrics as $row) {
            if ($row['overloaded_count'] > 0) {
                $alerts[] = [
                    'id' => "workload-{$row['unit_id']}",
                    'category' => 'WORKLOAD',
                    'unit_code' => $row['unit_code'],
                    'title' => 'Amaran Beban Mengajar',
                    'description' => "{$row['overloaded_count']} pensyarah di {$row['unit_code']} melebihi penanda aras 18.0 jam/minggu.",
                    'time_label' => 'Semasa',
                    'href' => '/master-data/staff',
                ];
            }

            if ($row['clash_count'] > 0) {
                $alerts[] = [
                    'id' => "clash-{$row['unit_id']}",
                    'category' => 'CLASH',
                    'unit_code' => $row['unit_code'],
                    'title' => 'Pertembungan Jadual',
                    'description' => "{$row['clash_count']} pertembungan slot bilik dikesan bagi {$row['unit_code']}.",
                    'time_label' => 'Aktif',
                    'href' => '/timetable',
                ];
            }

            if ($row['pending_offerings'] > 0) {
                $alerts[] = [
                    'id' => "approval-{$row['unit_id']}",
                    'category' => 'APPROVAL',
                    'unit_code' => $row['unit_code'],
                    'title' => 'Menunggu Kelulusan',
                    'description' => "{$row['pending_offerings']} penawaran kursus {$row['unit_code']} masih menunggu semakan PPPA.",
                    'time_label' => 'Semasa',
                    'href' => '/course-offerings',
                ];
            }

            if ($row['pending_swaps'] > 0) {
                $alerts[] = [
                    'id' => "swap-{$row['unit_id']}",
                    'category' => 'SWAP',
                    'unit_code' => $row['unit_code'],
                    'title' => 'Permohonan Bilik',
                    'description' => "{$row['pending_swaps']} tempahan/penukaran bilik menunggu kelulusan PPH/PPPL.",
                    'time_label' => 'Menunggu',
                    'href' => '/rooms',
                ];
            }
        }

        return $alerts;
    }

    private function durationInHours(string $startTime, string $endTime): float
    {
        $start = strtotime($startTime);
        $end = strtotime($endTime);
        if ($start === false || $end === false || $end <= $start) {
            return 0.0;
        }

        return ($end - $start) / 3600;
    }

    private function roomTypeBucket(string $roomType): string
    {
        $upper = strtoupper($roomType);

        return match (true) {
            str_contains($upper, 'LAB') => 'LAB',
            str_contains($upper, 'LECTURE') => 'LECTURE_HALL',
            default => 'SEMINAR',
        };
    }

    private function toPercent(float $scheduledHours, int $roomCount): int
    {
        if ($roomCount <= 0) {
            return 0;
        }

        $capacity = $roomCount * self::DAILY_OPERATING_HOURS;

        return (int) min(100, round(($scheduledHours / $capacity) * 100));
    }
}
