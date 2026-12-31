<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AcademicCurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $unitIds = DB::table('academic_units')->pluck('id', 'code');

        // Academic sessions with MyNemo kodsesi natural sync keys
        $sessions = [
            ['session_code' => 'I202425-I', 'name' => 'SEMESTER I SESI 2024/2025 - IJAZAH', 'session_year' => '2024/2025', 'semester' => 'SEM 1', 'academic_level' => 'DEGREE', 'cohort_sequence' => 91, 'source' => 'SMP', 'start_date' => '2024-10-07', 'end_date' => '2025-02-14', 'is_current' => false],
            ['session_code' => 'I202526-I', 'name' => 'SEMESTER I SESI 2025/2026 - IJAZAH', 'session_year' => '2025/2026', 'semester' => 'SEM 1', 'academic_level' => 'DEGREE', 'cohort_sequence' => 94, 'source' => 'SMP', 'start_date' => '2025-10-06', 'end_date' => '2026-02-13', 'is_current' => false],
            ['session_code' => 'I202627-I', 'name' => 'SEMESTER I SESI 2026/2027 - IJAZAH', 'session_year' => '2026/2027', 'semester' => 'SEM 1', 'academic_level' => 'DEGREE', 'cohort_sequence' => 97, 'source' => 'SMP', 'start_date' => '2026-10-05', 'end_date' => '2027-02-12', 'is_current' => true],
            ['session_code' => 'I202728-I', 'name' => 'SEMESTER I SESI 2027/2028 - IJAZAH', 'session_year' => '2027/2028', 'semester' => 'SEM 1', 'academic_level' => 'DEGREE', 'cohort_sequence' => 100, 'source' => 'SMP', 'start_date' => '2027-10-04', 'end_date' => '2028-02-11', 'is_current' => false],
        ];
        foreach ($sessions as $s) {
            DB::table('academic_sessions')->updateOrInsert(
                ['session_code' => $s['session_code']],
                array_merge($s, ['is_active' => true, 'updated_at' => $now, 'created_at' => $now, 'deleted_at' => null])
            );
        }

        $sessionIds = DB::table('academic_sessions')->pluck('id', 'session_code');

        // Programmes
        $programmes = [
            ['program_code' => 'BSCS-SE', 'unit' => 'FSKM', 'dept' => 'FSKM-SK', 'name_ms' => 'Sarjana Muda Sains Komputer (Kejuruteraan Perisian)', 'name_en' => 'Bachelor of Computer Science (Software Engineering)', 'academic_level' => 'DEGREE', 'long_sem' => 7, 'short_sem' => 1, 'years' => 3.50],
            ['program_code' => 'BSCS-DA', 'unit' => 'FSKM', 'dept' => 'FSKM-SK', 'name_ms' => 'Sarjana Muda Sains Komputer (Analitik Data)', 'name_en' => 'Bachelor of Computer Science (Data Analytics)', 'academic_level' => 'DEGREE', 'long_sem' => 7, 'short_sem' => 1, 'years' => 3.50],
            ['program_code' => 'BSMATH', 'unit' => 'FSKM', 'dept' => 'FSKM-MAT', 'name_ms' => 'Sarjana Muda Sains (Matematik Gunaan)', 'name_en' => 'Bachelor of Science (Applied Mathematics)', 'academic_level' => 'DEGREE', 'long_sem' => 6, 'short_sem' => 0, 'years' => 3.00],
        ];
        foreach ($programmes as $p) {
            DB::table('programmes')->updateOrInsert(
                ['program_code' => $p['program_code']],
                [
                    'unit_id' => $unitIds[$p['unit']],
                    'department_unit_id' => $unitIds[$p['dept']],
                    'name_ms' => $p['name_ms'],
                    'name_en' => $p['name_en'],
                    'academic_level' => $p['academic_level'],
                    'study_duration_long_semesters' => $p['long_sem'],
                    'study_duration_short_semesters' => $p['short_sem'],
                    'study_duration_years' => $p['years'],
                    'status' => 'ACTIVE',
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }

        $progIds = DB::table('programmes')->pluck('id', 'program_code');

        // Link sample home programme on FSKM staff
        DB::table('staff_profiles')
            ->where('staff_num', 'STF-1042')
            ->update(['programme_id' => $progIds['BSCS-SE']]);

        // Accreditation profiles (standardized accreditation_level)
        $accreditations = [
            ['prog' => 'BSCS-SE', 'ref' => 'MQA/FA/2024/001', 'body' => 'MQA', 'level' => 'FULL', 'from' => '2024-01-01', 'until' => '2029-12-31', 'reaudit' => '2029-06-01'],
            ['prog' => 'BSCS-DA', 'ref' => 'MQA/PA/2025/014', 'body' => 'MQA', 'level' => 'PROVISIONAL', 'from' => '2025-03-01', 'until' => '2028-02-28', 'reaudit' => '2027-09-01'],
            ['prog' => 'BSMATH', 'ref' => 'MQA/FA/2023/088', 'body' => 'MQA', 'level' => 'FULL', 'from' => '2023-01-01', 'until' => '2028-12-31', 'reaudit' => '2028-05-01'],
        ];
        foreach ($accreditations as $acc) {
            DB::table('accreditation_profiles')->updateOrInsert(
                ['accreditation_ref' => $acc['ref']],
                [
                    'programme_id' => $progIds[$acc['prog']],
                    'accreditation_body' => $acc['body'],
                    'accreditation_level' => $acc['level'],
                    'valid_from' => $acc['from'],
                    'valid_until' => $acc['until'],
                    'estimated_reaudit_date' => $acc['reaudit'],
                    'remarks' => 'Rekod akreditasi contoh untuk UMT-iTAF v2.0.',
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // Courses
        $courses = [
            ['code' => 'CSF3104', 'unit' => 'FSKM', 'prog' => 'BSCS-SE', 'title_ms' => 'Sistem Pangkalan Data', 'title_en' => 'Database Systems', 'credit' => 3.00, 'theory' => 2, 'practical' => 1, 'cls' => 'CORE', 'exam' => 2.50, 'uni' => false, 'senate' => 'SENAT-2024-09'],
            ['code' => 'CSF3201', 'unit' => 'FSKM', 'prog' => 'BSCS-SE', 'title_ms' => 'Kejuruteraan Perisian', 'title_en' => 'Software Engineering', 'credit' => 3.00, 'theory' => 3, 'practical' => 0, 'cls' => 'CORE', 'exam' => 2.50, 'uni' => false, 'senate' => 'SENAT-2024-09'],
            ['code' => 'CSF3302', 'unit' => 'FSKM', 'prog' => 'BSCS-DA', 'title_ms' => 'Perlombongan Data', 'title_en' => 'Data Mining', 'credit' => 3.00, 'theory' => 2, 'practical' => 1, 'cls' => 'CORE', 'exam' => 2.00, 'uni' => false, 'senate' => 'SENAT-2025-02'],
            ['code' => 'MPU3193', 'unit' => 'PPAL', 'prog' => null, 'title_ms' => 'Falsafah dan Isu Semasa', 'title_en' => 'Philosophy and Current Issues', 'credit' => 2.00, 'theory' => 2, 'practical' => 0, 'cls' => 'UNIVERSITY', 'exam' => 1.50, 'uni' => true, 'senate' => 'SENAT-2023-04'],
        ];
        foreach ($courses as $c) {
            DB::table('courses')->updateOrInsert(
                ['course_code' => $c['code']],
                [
                    'unit_id' => $unitIds[$c['unit']],
                    'programme_id' => $c['prog'] ? $progIds[$c['prog']] : null,
                    'first_offered_session_id' => $sessionIds['I202425-I'],
                    'title_ms' => $c['title_ms'],
                    'title_en' => $c['title_en'],
                    'credit_hours' => $c['credit'],
                    'theory_credits' => $c['theory'],
                    'practical_credits' => $c['practical'],
                    'course_classification' => $c['cls'],
                    'exam_hours' => $c['exam'],
                    'is_university_course' => $c['uni'],
                    'senate_reference' => $c['senate'],
                    'status' => 'ACTIVE',
                    'is_active' => true,
                    'updated_at' => $now,
                    'created_at' => $now,
                    'deleted_at' => null,
                ]
            );
        }

        $courseIds = DB::table('courses')->pluck('id', 'course_code');

        // Programme schemes & scheme courses
        DB::table('programme_schemes')->updateOrInsert(
            ['programme_id' => $progIds['BSCS-SE'], 'scheme_code' => 'SCH-2026'],
            [
                'effective_session_id' => $sessionIds['I202627-I'],
                'cloned_from_scheme_id' => null,
                'status' => 'ACTIVE',
                'updated_at' => $now,
                'created_at' => $now,
                'deleted_at' => null,
            ]
        );
        $schemeId = DB::table('programme_schemes')
            ->where('programme_id', $progIds['BSCS-SE'])
            ->where('scheme_code', 'SCH-2026')
            ->value('id');

        $schemeCourses = [
            ['course' => 'CSF3104', 'year' => 2, 'sem' => 1, 'cat' => 'CORE', 'size' => 45],
            ['course' => 'CSF3201', 'year' => 2, 'sem' => 1, 'cat' => 'CORE', 'size' => 45],
            ['course' => 'MPU3193', 'year' => 1, 'sem' => 1, 'cat' => 'UNI', 'size' => 120],
        ];
        foreach ($schemeCourses as $sc) {
            DB::table('programme_scheme_courses')->updateOrInsert(
                ['programme_scheme_id' => $schemeId, 'course_id' => $courseIds[$sc['course']]],
                [
                    'study_year' => $sc['year'],
                    'semester_num' => $sc['sem'],
                    'course_category' => $sc['cat'],
                    'citizenship_type' => 'ALL',
                    'default_section_size' => $sc['size'],
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }
    }
}
