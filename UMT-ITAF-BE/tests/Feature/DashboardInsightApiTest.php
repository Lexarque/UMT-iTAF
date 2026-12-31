<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Shared\Adapters\Contracts\AiServiceAdapterInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class DashboardInsightApiTest extends TestCase
{
    use RefreshDatabase;

    private int $sessionId;

    private int $unitId;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        config([
            'itaf.prototype_open_dashboard' => true,
            'services.ai.per_user_per_minute' => 2,
            'services.ai.cache_ttl_minutes' => 60,
        ]);

        // Re-register routes isn't needed since we test controller/middleware with open config override in tests
        $this->seedDashboardFixtures();
    }

    public function test_dashboard_endpoint_returns_aggregated_metrics_without_calling_ai(): void
    {
        $mock = $this->createMock(AiServiceAdapterInterface::class);
        $mock->expects($this->never())->method('generateExecutiveInsight');
        $this->app->instance(AiServiceAdapterInterface::class, $mock);

        // Bind a Sanctum-bypassing middleware check when prototype toggle was off at boot
        $this->withoutMiddleware();

        $response = $this->getJson("/api/v1/dashboard?session_id={$this->sessionId}");

        $response->assertOk()
            ->assertJsonPath('data.role_scope', 'DEAN')
            ->assertJsonPath('data.session.session_code', 'I202627-I')
            ->assertJsonPath('data.kpis.total_offerings', 2)
            ->assertJsonPath('data.kpis.approved_offerings', 1)
            ->assertJsonPath('data.kpis.overloaded_staff_count', 1)
            ->assertJsonPath('data.ai_quota.daily_limit', 20);
    }

    public function test_generate_insight_persists_record_and_reuses_cache_for_unchanged_metrics(): void
    {
        $mock = $this->createMock(AiServiceAdapterInterface::class);
        $mock->expects($this->once())
            ->method('generateExecutiveInsight')
            ->willReturn([
                'risk_level' => 'MEDIUM',
                'ai_summary' => 'Satu penawaran diluluskan dan satu sedang menunggu semakan.',
                'recommendations' => ['Semak penawaran tertunggak.'],
                'is_fallback' => false,
                'meta' => [
                    'driver' => 'gemini',
                    'model' => 'gemini-2.5-flash-lite',
                    'latency_ms' => 420,
                    'prompt_tokens' => 150,
                    'completion_tokens' => 45,
                    'total_tokens' => 195,
                    'fallback_reason' => null,
                ],
            ]);
        $this->app->instance(AiServiceAdapterInterface::class, $mock);
        $this->withoutMiddleware();

        $first = $this->postJson('/api/v1/dashboard/insights/generate', [
            'session_id' => $this->sessionId,
            'unit_id' => $this->unitId,
            'role_scope' => 'DEAN',
        ]);

        $first->assertOk()
            ->assertJsonPath('data.was_cached', false)
            ->assertJsonPath('data.insight.risk_level', 'MEDIUM')
            ->assertJsonPath('data.meta.total_tokens', 195);

        $second = $this->postJson('/api/v1/dashboard/insights/generate', [
            'session_id' => $this->sessionId,
            'unit_id' => $this->unitId,
            'role_scope' => 'DEAN',
        ]);

        $second->assertOk()
            ->assertJsonPath('data.was_cached', true)
            ->assertJsonPath('data.meta.total_tokens', 0);

        $this->assertDatabaseCount('executive_insights', 1);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    private function seedDashboardFixtures(): void
    {
        $now = now();

        $this->unitId = DB::table('academic_units')->insertGetId([
            'code' => 'FSKM',
            'name_ms' => 'Fakulti Sains Komputer & Matematik',
            'name_en' => 'Faculty of Computer Science & Mathematics',
            'unit_type' => 'FACULTY',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->sessionId = DB::table('academic_sessions')->insertGetId([
            'session_code' => 'I202627-I',
            'name' => 'Sesi 2026/2027 Semester 1',
            'session_year' => '2026/2027',
            'semester' => '1',
            'academic_level' => 'DEGREE',
            'is_current' => true,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $userId = DB::table('users')->insertGetId([
            'name' => 'Dean Demo',
            'email' => 'dean@example.umt.edu.my',
            'password' => Hash::make('password'),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $staffId = DB::table('staff_profiles')->insertGetId([
            'staff_num' => 'S001',
            'full_name' => 'Dr. Test',
            'email' => 'dr.test@example.umt.edu.my',
            'unit_id' => $this->unitId,
            'academic_position' => 'Pensyarah Kanan',
            'employment_type' => 'FULL_TIME',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('staff_kpis')->insert([
            'staff_profile_id' => $staffId,
            'kpi_year' => 2026,
            'total_teaching_hours' => 20.0,
            'kpi_score' => 92.5,
            'verification_status' => 'VERIFIED',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $courseId = DB::table('courses')->insertGetId([
            'course_code' => 'CSF3104',
            'title_ms' => 'Kejuruteraan Perisian',
            'title_en' => 'Software Engineering',
            'unit_id' => $this->unitId,
            'credit_hours' => 3,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $buildingId = DB::table('buildings')->insertGetId([
            'code' => 'BLD-1',
            'name' => 'Bangunan Kuliah',
            'owner_unit_id' => $this->unitId,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $roomId = DB::table('rooms')->insertGetId([
            'building_id' => $buildingId,
            'owner_unit_id' => $this->unitId,
            'room_code' => 'DK-1',
            'room_name' => 'Dewan Kuliah 1',
            'room_type' => 'LECTURE_HALL',
            'capacity' => 120,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $approvedId = DB::table('course_offerings')->insertGetId([
            'reference_num' => 'OFF-001',
            'academic_session_id' => $this->sessionId,
            'course_id' => $courseId,
            'unit_id' => $this->unitId,
            'offering_type' => 'OPEN',
            'teaching_mode' => 'F2F',
            'group_code' => 'K1',
            'student_count' => 60,
            'status' => 'APPROVED',
            'created_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('course_offerings')->insert([
            'reference_num' => 'OFF-002',
            'academic_session_id' => $this->sessionId,
            'course_id' => $courseId,
            'unit_id' => $this->unitId,
            'offering_type' => 'OPEN',
            'teaching_mode' => 'F2F',
            'group_code' => 'K2',
            'student_count' => 45,
            'status' => 'SUBMITTED',
            'created_by' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('timetable_entries')->insert([
            'academic_session_id' => $this->sessionId,
            'course_offering_id' => $approvedId,
            'room_id' => $roomId,
            'day_of_week' => 'MON',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'is_confirmed' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
