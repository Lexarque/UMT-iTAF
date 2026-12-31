<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AdminSupportApiTest extends TestCase
{
    use RefreshDatabase;

    private int $userId;

    private int $roleId;

    private int $permissionId;

    private int $unitId;

    private int $staffId;

    protected function setUp(): void
    {
        parent::setUp();

        $now = now();

        $this->unitId = DB::table('academic_units')->insertGetId([
            'code' => 'FSKM',
            'name_ms' => 'Fakulti Sains Komputer & Matematik',
            'unit_type' => 'FACULTY',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->staffId = DB::table('staff_profiles')->insertGetId([
            'staff_num' => 'ADM-01',
            'full_name' => 'Admin Test',
            'email' => 'admin.test@example.umt.edu.my',
            'unit_id' => $this->unitId,
            'academic_position' => 'Pegawai IT',
            'employment_type' => 'FULL_TIME',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->userId = DB::table('users')->insertGetId([
            'staff_profile_id' => $this->staffId,
            'name' => 'Admin Test',
            'email' => 'admin.test@example.umt.edu.my',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->roleId = DB::table('roles')->insertGetId([
            'code' => 'ADMIN',
            'name' => 'Pentadbir Sistem',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->permissionId = DB::table('permissions')->insertGetId([
            'code' => 'offerings.manage',
            'module_group' => 'OFFERINGS',
            'description' => 'Manage course offerings',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('user_role_assignments')->insert([
            'user_id' => $this->userId,
            'role_id' => $this->roleId,
            'unit_id' => null,
            'created_at' => $now,
        ]);

        $this->withoutMiddleware();
    }

    public function test_rbac_matrix_and_extra_permissions_workflow(): void
    {
        $this->getJson('/api/v1/admin/rbac/matrix')
            ->assertOk()
            ->assertJsonPath('data.roles.0.code', 'ADMIN')
            ->assertJsonPath('data.permissions.0.code', 'offerings.manage');

        $this->putJson("/api/v1/admin/rbac/roles/{$this->roleId}/permissions", [
            'permission_ids' => [$this->permissionId],
        ])->assertOk()
            ->assertJsonPath('data.permission_ids.0', $this->permissionId);

        $grantRes = $this->postJson("/api/v1/admin/users/{$this->userId}/extra-permissions", [
            'permission_id' => $this->permissionId,
            'unit_id' => $this->unitId,
            'expires_at' => now()->addMonth()->toDateString(),
        ]);
        $grantRes->assertCreated();
        $grantId = (int) $grantRes->json('data.id');

        $this->getJson('/api/v1/admin/users?per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.extra_permissions.0.permission_code', 'offerings.manage');

        $this->deleteJson("/api/v1/admin/extra-permissions/{$grantId}")
            ->assertNoContent();

        $this->assertDatabaseMissing('user_extra_permissions', ['id' => $grantId]);
    }

    public function test_reference_options_crud_and_pic_contact_upsert(): void
    {
        $create = $this->postJson('/api/v1/admin/reference-options', [
            'category_code' => 'ROOM_TYPE',
            'code' => 'LECTURE_HALL',
            'label_bm' => 'Dewan Kuliah',
            'sort_order' => 1,
        ]);
        $create->assertCreated();
        $optionId = (int) $create->json('data.id');

        $this->postJson('/api/v1/admin/reference-options', [
            'category_code' => 'ROOM_TYPE',
            'code' => 'LECTURE_HALL',
            'label_bm' => 'Duplikat',
        ])->assertStatus(422);

        $this->putJson("/api/v1/admin/reference-options/{$optionId}", [
            'label_bm' => 'Dewan Kuliah Utama',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.label_bm', 'Dewan Kuliah Utama')
            ->assertJsonPath('data.is_active', false);

        $this->getJson('/api/v1/admin/reference-options?category_code=ROOM_TYPE&per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->deleteJson("/api/v1/admin/reference-options/{$optionId}")
            ->assertNoContent();

        $this->postJson('/api/v1/admin/pic-contacts', [
            'unit_id' => $this->unitId,
            'staff_profile_id' => $this->staffId,
            'letter_signatory_name' => 'Prof. Demo',
            'letter_signatory_position' => 'Dekan FSKM',
        ])->assertOk();

        $this->getJson('/api/v1/admin/pic-contacts?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.0.letter_signatory_name', 'Prof. Demo');
    }

    public function test_api_client_hashes_token_rotates_and_writes_audit_logs(): void
    {
        $create = $this->postJson('/api/v1/admin/api-clients', [
            'name' => 'MyNemo Test Client',
            'owner_name' => 'Pusat Digital',
            'owner_email' => 'ped@example.umt.edu.my',
            'scopes' => ['offerings:read', 'schedules:read'],
            'expires_days' => 90,
        ]);
        $create->assertCreated();

        $clientId = (int) $create->json('data.id');
        $plainToken = (string) $create->json('data.plain_token');
        $this->assertStringStartsWith('itaf_', $plainToken);

        $storedHash = (string) DB::table('api_clients')->where('id', $clientId)->value('token_hash');
        $this->assertNotSame($plainToken, $storedHash);
        $this->assertTrue(Hash::check($plainToken, $storedHash));

        $rotate = $this->postJson("/api/v1/admin/api-clients/{$clientId}/rotate", [
            'overlap_days' => 7,
        ]);
        $rotate->assertOk();
        $newToken = (string) $rotate->json('data.plain_token');
        $this->assertNotSame($plainToken, $newToken);

        $this->getJson('/api/v1/admin/audit-logs?entity_type=api_clients&per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }
}
