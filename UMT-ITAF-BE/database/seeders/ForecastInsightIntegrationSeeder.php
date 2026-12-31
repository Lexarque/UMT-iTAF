<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ForecastInsightIntegrationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $unitIds = DB::table('academic_units')->pluck('id', 'code');
        $sessionIds = DB::table('academic_sessions')->pluck('id', 'session_code');
        $progIds = DB::table('programmes')->pluck('id', 'program_code');
        $courseIds = DB::table('courses')->pluck('id', 'course_code');
        $userIds = DB::table('users')->pluck('id', 'email');
        $schemeId = DB::table('programme_schemes')
            ->where('programme_id', $progIds['BSCS-SE'])
            ->where('scheme_code', 'SCH-2026')
            ->value('id');

        // Enrollment histories (for forecasting)
        $histories = [
            ['sess' => 'I202425-I', 'year' => 1, 'count' => 108],
            ['sess' => 'I202526-I', 'year' => 1, 'count' => 115],
            ['sess' => 'I202627-I', 'year' => 1, 'count' => 122],
        ];
        foreach ($histories as $h) {
            DB::table('enrollment_histories')->updateOrInsert(
                [
                    'programme_id' => $progIds['BSCS-SE'],
                    'academic_session_id' => $sessionIds[$h['sess']],
                    'study_year' => $h['year'],
                ],
                ['intake_count' => $h['count'], 'source' => 'MYNEMO', 'recorded_at' => $now]
            );
        }

        // Programme forecast + forecast courses
        DB::table('programme_forecasts')->updateOrInsert(
            [
                'programme_id' => $progIds['BSCS-SE'],
                'programme_scheme_id' => $schemeId,
                'target_session_id' => $sessionIds['I202728-I'],
            ],
            [
                'is_manual_baseline' => false,
                'baseline_intake' => null,
                'projected_students' => 240,
                'projected_sections' => 6,
                'estimated_rooms' => 4,
                'estimated_lecturers' => 4,
                'status' => 'DRAFT',
                'created_by' => $userIds['aina.demo@example.umt.edu.my'],
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
        $forecastId = DB::table('programme_forecasts')
            ->where('programme_id', $progIds['BSCS-SE'])
            ->where('target_session_id', $sessionIds['I202728-I'])
            ->value('id');

        DB::table('programme_forecast_courses')->updateOrInsert(
            ['programme_forecast_id' => $forecastId, 'course_id' => $courseIds['CSF3104']],
            [
                'study_year' => 2,
                'semester_num' => 1,
                'projected_students' => 120,
                'estimated_sections' => 3,
                'estimated_rooms' => 2,
                'estimated_lecturers' => 2,
            ]
        );
        DB::table('programme_forecast_courses')->updateOrInsert(
            ['programme_forecast_id' => $forecastId, 'course_id' => $courseIds['CSF3201']],
            [
                'study_year' => 2,
                'semester_num' => 1,
                'projected_students' => 120,
                'estimated_sections' => 3,
                'estimated_rooms' => 2,
                'estimated_lecturers' => 2,
            ]
        );

        // AI executive insight (demo fallback-ready)
        if (! DB::table('executive_insights')
            ->where('academic_session_id', $sessionIds['I202627-I'])
            ->where('role_scope', 'DEAN')
            ->exists()) {
            DB::table('executive_insights')->insert([
                'academic_session_id' => $sessionIds['I202627-I'],
                'unit_id' => $unitIds['FSKM'],
                'role_scope' => 'DEAN',
                'risk_level' => 'MEDIUM',
                'ai_summary' => '2 daripada 3 penawaran telah diluluskan. Bilik MK1 hampir mencapai kapasiti puncak pada hari Isnin.',
                'recommendations' => json_encode([
                    'Pindahkan satu kumpulan amali ke MK2 pada slot Selasa petang.',
                    'Semak baki 1 penawaran berstatus Dihantar sebelum minggu penjadualan.',
                ]),
                'is_fallback' => false,
                'generated_at' => $now,
            ]);
        }

        // API client (hashed demo token, scoped, expiring)
        DB::table('api_clients')->updateOrInsert(
            ['name' => 'MyNemo Demo Client (PED)'],
            [
                'owner_name' => 'Pusat Digital Demo',
                'owner_email' => 'ped.demo@example.umt.edu.my',
                'scope_unit_id' => null,
                'token_hash' => Hash::make('demo-mynemo-token-do-not-use-in-prod'),
                'scopes' => json_encode(['offerings:read', 'schedules:read', 'sessions:sync']),
                'expires_at' => $now->copy()->addMonths(3),
                'overlap_until' => $now->copy()->addMonths(3)->addDays(7),
                'is_active' => true,
                'last_used_at' => null,
                'updated_at' => $now,
                'created_at' => $now,
            ]
        );
        $clientId = DB::table('api_clients')->where('name', 'MyNemo Demo Client (PED)')->value('id');

        if (! DB::table('integration_sync_logs')->where('api_client_id', $clientId)->exists()) {
            DB::table('integration_sync_logs')->insert([
                'api_client_id' => $clientId,
                'direction' => 'INBOUND',
                'target_system' => 'MyNemo',
                'endpoint' => '/api/v1/integrations/mynemo/sessions',
                'http_status' => 200,
                'status' => 'SUCCESS',
                'payload_summary' => json_encode(['records_synced' => 4, 'sample_code' => 'I202627-I']),
                'synced_at' => $now,
            ]);
        }

        // Support ticket sample
        if (! DB::table('support_tickets')->where('subject', 'Ujian Butang Sokongan')->exists()) {
            DB::table('support_tickets')->insert([
                'user_id' => $userIds['citra.demo@example.umt.edu.my'],
                'subject' => 'Ujian Butang Sokongan',
                'message' => 'Laporan contoh untuk mengesahkan aliran emel sokongan beratur.',
                'status' => 'QUEUED',
                'sent_at' => null,
                'created_at' => $now,
            ]);
        }

        // Append-only audit log entry (never update/delete due to NFR-07 trigger!)
        if (! DB::table('audit_logs')
            ->where('entity_type', 'database_seed')
            ->where('entity_id', 1)
            ->exists()) {
            DB::table('audit_logs')->insert([
                'user_id' => $userIds['admin.demo@example.umt.edu.my'],
                'action' => 'SEED',
                'entity_type' => 'database_seed',
                'entity_id' => 1,
                'old_values' => null,
                'new_values' => json_encode(['schema_tables' => 42, 'mode' => 'synthetic_anonymized']),
                'ip_address' => '127.0.0.1',
                'created_at' => $now,
            ]);
        }
    }
}
