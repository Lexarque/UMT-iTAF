<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OperationsAndKpiSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $unitIds = DB::table('academic_units')->pluck('id', 'code');
        $sessionIds = DB::table('academic_sessions')->pluck('id', 'session_code');
        $courseIds = DB::table('courses')->pluck('id', 'course_code');
        $progIds = DB::table('programmes')->pluck('id', 'program_code');
        $staffIds = DB::table('staff_profiles')->pluck('id', 'staff_num');
        $roomIds = DB::table('rooms')->pluck('id', 'room_code');
        $userIds = DB::table('users')->pluck('id', 'email');
        $wlIds = DB::table('workload_definitions')->pluck('id', 'code');

        // Course offerings
        $offerings = [
            [
                'reference_num' => 'OFF-2627-001',
                'course' => 'CSF3104',
                'unit' => 'FSKM',
                'room' => 'MK1',
                'type' => 'CLOSE',
                'mode' => 'F2F',
                'group' => 'K1',
                'students' => 42,
                'lecture' => 2.00,
                'lab' => 2.00,
                'tutorial' => 0.00,
                'fieldwork' => 0.00,
                'total' => 4.00,
                'status' => 'APPROVED',
            ],
            [
                'reference_num' => 'OFF-2627-002',
                'course' => 'CSF3201',
                'unit' => 'FSKM',
                'room' => 'DK2',
                'type' => 'CLOSE',
                'mode' => 'F2F',
                'group' => 'K1',
                'students' => 85,
                'lecture' => 3.00,
                'lab' => 0.00,
                'tutorial' => 0.00,
                'fieldwork' => 0.00,
                'total' => 3.00,
                'status' => 'SUBMITTED',
            ],
            [
                'reference_num' => 'OFF-2627-003',
                'course' => 'MPU3193',
                'unit' => 'PPAL',
                'room' => null,
                'type' => 'OPEN',
                'mode' => 'ONLINE',
                'group' => 'K1',
                'students' => 120,
                'lecture' => 2.00,
                'lab' => 0.00,
                'tutorial' => 0.00,
                'fieldwork' => 0.00,
                'total' => 2.00,
                'status' => 'APPROVED',
            ],
        ];

        foreach ($offerings as $o) {
            DB::table('course_offerings')->updateOrInsert(
                ['reference_num' => $o['reference_num']],
                [
                    'academic_session_id' => $sessionIds['I202627-I'],
                    'course_id' => $courseIds[$o['course']],
                    'unit_id' => $unitIds[$o['unit']],
                    'preferred_room_id' => $o['room'] ? $roomIds[$o['room']] : null,
                    'offering_type' => $o['type'],
                    'teaching_mode' => $o['mode'],
                    'group_code' => $o['group'],
                    'student_count' => $o['students'],
                    'is_cross_listed' => false,
                    'is_time_synchronized' => false,
                    'lecture_hours' => $o['lecture'],
                    'lab_hours' => $o['lab'],
                    'tutorial_hours' => $o['tutorial'],
                    'fieldwork_hours' => $o['fieldwork'],
                    'total_teaching_hours' => $o['total'],
                    'status' => $o['status'],
                    'created_by' => $userIds['aina.demo@example.umt.edu.my'],
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }

        $offIds = DB::table('course_offerings')->pluck('id', 'reference_num');

        DB::table('course_offering_programmes')->updateOrInsert(
            ['course_offering_id' => $offIds['OFF-2627-001'], 'programme_id' => $progIds['BSCS-SE']],
            ['target_semester_num' => 3]
        );
        DB::table('course_offering_programmes')->updateOrInsert(
            ['course_offering_id' => $offIds['OFF-2627-001'], 'programme_id' => $progIds['BSCS-DA']],
            ['target_semester_num' => 3]
        );

        $lecturers = [
            ['off' => 'OFF-2627-001', 'staff' => 'STF-1042', 'role' => 'COORDINATOR', 'comp' => 'LECTURE', 'hrs' => 2.00],
            ['off' => 'OFF-2627-001', 'staff' => 'STF-1108', 'role' => 'INSTRUCTOR', 'comp' => 'LAB', 'hrs' => 2.00],
            ['off' => 'OFF-2627-002', 'staff' => 'STF-1088', 'role' => 'COORDINATOR', 'comp' => 'LECTURE', 'hrs' => 3.00],
            ['off' => 'OFF-2627-003', 'staff' => 'PT-0094', 'role' => 'INSTRUCTOR', 'comp' => 'LECTURE', 'hrs' => 2.00],
        ];
        foreach ($lecturers as $l) {
            DB::table('course_offering_lecturers')->updateOrInsert(
                [
                    'course_offering_id' => $offIds[$l['off']],
                    'staff_profile_id' => $staffIds[$l['staff']],
                    'component_type' => $l['comp'],
                ],
                ['role' => $l['role'], 'allocated_hours' => $l['hrs'], 'created_at' => $now]
            );
        }

        // Approval workflow logs
        if (! DB::table('approval_workflows')
            ->where('approvable_type', 'course_offering')
            ->where('approvable_id', $offIds['OFF-2627-001'])
            ->exists()) {
            DB::table('approval_workflows')->insert([
                [
                    'approvable_type' => 'course_offering',
                    'approvable_id' => $offIds['OFF-2627-001'],
                    'action' => 'SUBMIT',
                    'acted_by' => $userIds['aina.demo@example.umt.edu.my'],
                    'remarks' => 'Dihantar untuk semakan PPPA.',
                    'acted_at' => $now->copy()->subDays(2),
                ],
                [
                    'approvable_type' => 'course_offering',
                    'approvable_id' => $offIds['OFF-2627-001'],
                    'action' => 'APPROVE',
                    'acted_by' => $userIds['pppa.demo@example.umt.edu.my'],
                    'remarks' => 'Diluluskan untuk penjadualan.',
                    'acted_at' => $now->copy()->subDay(),
                ],
            ]);
        }

        // Timetable constraints & entries (Sun-Thu + Fri online)
        DB::table('timetable_constraints')->updateOrInsert(
            ['academic_session_id' => $sessionIds['I202627-I'], 'rule_type' => 'DEFAULT_SUN_THU'],
            [
                'allow_fri_sat_online' => true,
                'max_daily_hours' => 6,
                'config' => json_encode(['min_gap_minutes' => 0, 'avoid_lunch_break' => true]),
                'is_active' => true,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        $ttEntries = [
            ['off' => 'OFF-2627-001', 'room' => 'MK1', 'day' => 'MON', 'start' => '08:00:00', 'end' => '10:00:00', 'confirmed' => true],
            ['off' => 'OFF-2627-003', 'room' => null, 'day' => 'FRI', 'start' => '09:00:00', 'end' => '11:00:00', 'confirmed' => true],
        ];
        foreach ($ttEntries as $tt) {
            DB::table('timetable_entries')->updateOrInsert(
                [
                    'academic_session_id' => $sessionIds['I202627-I'],
                    'course_offering_id' => $offIds[$tt['off']],
                    'day_of_week' => $tt['day'],
                    'start_time' => $tt['start'],
                ],
                [
                    'room_id' => $tt['room'] ? $roomIds[$tt['room']] : null,
                    'end_time' => $tt['end'],
                    'is_confirmed' => $tt['confirmed'],
                    'conflict_note' => null,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // Room request (booking)
        DB::table('room_requests')->updateOrInsert(
            [
                'request_type' => 'BOOKING',
                'requester_id' => $userIds['citra.demo@example.umt.edu.my'],
                'room_id' => $roomIds['BS1'],
                'requested_date' => '2026-10-14',
                'start_time' => '14:00:00',
            ],
            [
                'timetable_entry_id' => null,
                'day_of_week' => 'WED',
                'end_time' => '16:00:00',
                'expected_capacity' => 28,
                'purpose' => 'Bengkel Projek Sains Data',
                'status' => 'SUBMITTED',
                'reviewed_by' => null,
                'remarks' => null,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );

        // Lecturer course preference
        DB::table('lecturer_course_potentials')->updateOrInsert(
            [
                'staff_profile_id' => $staffIds['STF-1108'],
                'course_id' => $courseIds['CSF3302'],
                'academic_session_id' => $sessionIds['I202627-I'],
            ],
            ['notes' => 'Berminat mengajar komponen amali.', 'created_at' => $now]
        );

        // Dynamic KPI criteria (linked to Amanah PdP workload_definitions)
        $criteria = [
            ['code' => 'PITA_1', 'name' => 'PITA 1', 'cat' => 'Supervision', 'wl' => 'PITA_1', 'sup' => true, 'ltst' => true, 'sort' => 1],
            ['code' => 'PITA_2', 'name' => 'PITA 2', 'cat' => 'Supervision', 'wl' => 'PITA_2', 'sup' => true, 'ltst' => true, 'sort' => 2],
            ['code' => 'BACHELOR_CW', 'name' => 'SARJANA (KURSUS)', 'cat' => 'Supervision', 'wl' => 'BACHELOR_CW', 'sup' => true, 'ltst' => true, 'sort' => 3],
            ['code' => 'MSC_MAIN', 'name' => 'MSC UTAMA', 'cat' => 'Supervision', 'wl' => 'MSC_MAIN', 'sup' => true, 'ltst' => true, 'sort' => 4],
            ['code' => 'MSC_CO', 'name' => 'MSC BERSAMA', 'cat' => 'Supervision', 'wl' => 'MSC_CO', 'sup' => true, 'ltst' => true, 'sort' => 5],
            ['code' => 'PHD_MAIN', 'name' => 'PHD UTAMA', 'cat' => 'Supervision', 'wl' => 'PHD_MAIN', 'sup' => true, 'ltst' => true, 'sort' => 6],
            ['code' => 'PHD_CO', 'name' => 'PHD BERSAMA', 'cat' => 'Supervision', 'wl' => 'PHD_CO', 'sup' => true, 'ltst' => true, 'sort' => 7],
            ['code' => 'LI', 'name' => 'LATIHAN INDUSTRI', 'cat' => 'Supervision', 'wl' => 'LI', 'sup' => true, 'ltst' => true, 'sort' => 8],
        ];
        foreach ($criteria as $cr) {
            DB::table('staff_kpi_criteria')->updateOrInsert(
                ['code' => $cr['code']],
                [
                    'name' => $cr['name'],
                    'category' => $cr['cat'],
                    'description' => 'Kriteria KPI contoh ('.$cr['name'].').',
                    'workload_definition_id' => $wlIds[$cr['wl']],
                    'contributes_to_supervision_total' => $cr['sup'],
                    'contributes_to_ltst' => $cr['ltst'],
                    'is_active' => true,
                    'sort_order' => $cr['sort'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // Staff KPI header + frozen factor_snapshot values (2026)
        DB::table('staff_kpis')->updateOrInsert(
            ['staff_profile_id' => $staffIds['STF-1042'], 'kpi_year' => 2026],
            [
                'total_teaching_hours' => 12.00,
                'kpi_score' => 88.50,
                'verification_status' => 'VERIFIED',
                'verified_by' => $userIds['pendaftar.demo@example.umt.edu.my'],
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
        $kpiId = DB::table('staff_kpis')
            ->where('staff_profile_id', $staffIds['STF-1042'])
            ->where('kpi_year', 2026)
            ->value('id');

        $critIds = DB::table('staff_kpi_criteria')->pluck('id', 'code');
        $kpiCounts = [
            'PITA_1' => [0, 2.0000],
            'PITA_2' => [0, 2.0000],
            'BACHELOR_CW' => [0, 4.0000],
            'MSC_MAIN' => [0, 4.0000],
            'MSC_CO' => [0, 12.0000],
            'PHD_MAIN' => [0, 1.0000],
            'PHD_CO' => [2, 0.5000], // 2 * 0.5000 = 1.0000 LTST (matches reference screenshot!)
            'LI' => [0, 4.0000],
        ];
        foreach ($kpiCounts as $code => [$count, $factor]) {
            DB::table('staff_kpi_values')->updateOrInsert(
                ['staff_kpi_id' => $kpiId, 'staff_kpi_criterion_id' => $critIds[$code]],
                [
                    'actual_count' => $count,
                    'factor_snapshot' => $factor,
                    'total_hours' => round($count * $factor, 4),
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // Appointment letter (published)
        DB::table('appointment_letters')->updateOrInsert(
            ['letter_num' => 'UMT/PPPA/2026/001'],
            [
                'course_offering_id' => $offIds['OFF-2627-001'],
                'staff_profile_id' => $staffIds['STF-1042'],
                'is_published' => true,
                'published_by' => $userIds['pppa.demo@example.umt.edu.my'],
                'published_at' => $now,
                'pdf_path' => 'letters/2026/UMT_PPPA_2026_001.pdf',
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
    }
}
