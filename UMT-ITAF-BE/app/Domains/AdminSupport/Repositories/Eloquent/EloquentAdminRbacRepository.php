<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Repositories\Eloquent;

use App\Domains\AdminSupport\Repositories\Contracts\AdminRbacRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class EloquentAdminRbacRepository implements AdminRbacRepositoryInterface
{
    public function listRoles(): array
    {
        return DB::table('roles')
            ->orderBy('id')
            ->get(['id', 'code', 'name'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'code' => (string) $row->code,
                'name' => (string) $row->name,
            ])
            ->values()
            ->all();
    }

    public function listPermissions(): array
    {
        return DB::table('permissions')
            ->orderBy('module_group')
            ->orderBy('code')
            ->get(['id', 'code', 'module_group', 'description'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'code' => (string) $row->code,
                'module_group' => (string) $row->module_group,
                'description' => (string) $row->description,
            ])
            ->values()
            ->all();
    }

    public function getRolePermissionMap(): array
    {
        $rows = DB::table('role_permissions')->get(['role_id', 'permission_id']);
        $grouped = [];

        foreach ($rows as $row) {
            $roleId = (int) $row->role_id;
            $grouped[$roleId][] = (int) $row->permission_id;
        }

        $result = [];
        foreach ($grouped as $roleId => $permissionIds) {
            $result[] = [
                'role_id' => $roleId,
                'permission_ids' => array_values(array_unique($permissionIds)),
            ];
        }

        return $result;
    }

    public function roleExists(int $roleId): bool
    {
        return DB::table('roles')->where('id', $roleId)->exists();
    }

    public function syncRolePermissions(int $roleId, array $permissionIds): array
    {
        $validIds = DB::table('permissions')
            ->whereIn('id', $permissionIds)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        DB::table('role_permissions')->where('role_id', $roleId)->delete();

        $inserts = array_map(
            static fn (int $permissionId): array => [
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ],
            $validIds,
        );

        if ($inserts !== []) {
            DB::table('role_permissions')->insert($inserts);
        }

        return $validIds;
    }

    public function paginateUsers(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        $trimmed = $search !== null ? trim($search) : '';

        return DB::table('users')
            ->leftJoin('staff_profiles', 'users.staff_profile_id', '=', 'staff_profiles.id')
            ->whereNull('users.deleted_at')
            ->when($trimmed !== '', static function ($query) use ($trimmed): void {
                $like = "%{$trimmed}%";
                $query->where(static function ($nested) use ($like): void {
                    $nested->where('users.name', 'like', $like)
                        ->orWhere('users.email', 'like', $like)
                        ->orWhere('staff_profiles.staff_num', 'like', $like);
                });
            })
            ->orderBy('users.name')
            ->paginate($perPage, [
                'users.id',
                'users.name',
                'users.email',
                'users.is_active',
                'users.staff_profile_id',
                'staff_profiles.staff_num',
                'users.created_at',
            ]);
    }

    public function getRoleAssignmentsForUsers(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $rows = DB::table('user_role_assignments')
            ->join('roles', 'user_role_assignments.role_id', '=', 'roles.id')
            ->leftJoin('academic_units', 'user_role_assignments.unit_id', '=', 'academic_units.id')
            ->whereIn('user_role_assignments.user_id', $userIds)
            ->orderBy('roles.id')
            ->get([
                'user_role_assignments.id',
                'user_role_assignments.user_id',
                'user_role_assignments.role_id',
                'roles.code as role_code',
                'roles.name as role_name',
                'user_role_assignments.unit_id',
                'academic_units.code as unit_code',
            ]);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->user_id][] = [
                'id' => (int) $row->id,
                'role_id' => (int) $row->role_id,
                'role_code' => (string) $row->role_code,
                'role_name' => (string) $row->role_name,
                'unit_id' => $row->unit_id !== null ? (int) $row->unit_id : null,
                'unit_code' => $row->unit_code !== null ? (string) $row->unit_code : null,
            ];
        }

        return $map;
    }

    public function getExtraPermissionsForUsers(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        $rows = DB::table('user_extra_permissions')
            ->join('permissions', 'user_extra_permissions.permission_id', '=', 'permissions.id')
            ->join('users as grantor', 'user_extra_permissions.granted_by', '=', 'grantor.id')
            ->leftJoin('academic_units', 'user_extra_permissions.unit_id', '=', 'academic_units.id')
            ->whereIn('user_extra_permissions.user_id', $userIds)
            ->orderByDesc('user_extra_permissions.id')
            ->get([
                'user_extra_permissions.id',
                'user_extra_permissions.user_id',
                'user_extra_permissions.permission_id',
                'permissions.code as permission_code',
                'user_extra_permissions.unit_id',
                'academic_units.code as unit_code',
                'grantor.name as granted_by_name',
                'user_extra_permissions.expires_at',
                'user_extra_permissions.created_at',
            ]);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->user_id][] = [
                'id' => (int) $row->id,
                'permission_id' => (int) $row->permission_id,
                'permission_code' => (string) $row->permission_code,
                'unit_id' => $row->unit_id !== null ? (int) $row->unit_id : null,
                'unit_code' => $row->unit_code !== null ? (string) $row->unit_code : null,
                'granted_by_name' => (string) $row->granted_by_name,
                'expires_at' => $row->expires_at !== null ? substr((string) $row->expires_at, 0, 10) : null,
                'created_at' => substr((string) $row->created_at, 0, 16),
            ];
        }

        return $map;
    }

    public function setUserActiveStatus(int $userId, bool $isActive): ?object
    {
        $user = DB::table('users')->whereNull('deleted_at')->where('id', $userId)->first(['id', 'name', 'email', 'is_active']);
        if ($user === null) {
            return null;
        }

        DB::table('users')->where('id', $userId)->update([
            'is_active' => $isActive,
            'updated_at' => now(),
        ]);

        return DB::table('users')->where('id', $userId)->first(['id', 'name', 'email', 'is_active']);
    }

    public function assignRole(int $userId, int $roleId, ?int $unitId): array
    {
        $existing = DB::table('user_role_assignments')
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->when(
                $unitId !== null,
                static fn ($q) => $q->where('unit_id', $unitId),
                static fn ($q) => $q->whereNull('unit_id'),
            )
            ->first(['id']);

        if ($existing !== null) {
            return [
                'id' => (int) $existing->id,
                'user_id' => $userId,
                'role_id' => $roleId,
                'unit_id' => $unitId,
            ];
        }

        $id = DB::table('user_role_assignments')->insertGetId([
            'user_id' => $userId,
            'role_id' => $roleId,
            'unit_id' => $unitId,
            'created_at' => now(),
        ]);

        return [
            'id' => $id,
            'user_id' => $userId,
            'role_id' => $roleId,
            'unit_id' => $unitId,
        ];
    }

    public function findRoleAssignment(int $assignmentId): ?object
    {
        return DB::table('user_role_assignments')->where('id', $assignmentId)->first();
    }

    public function removeRoleAssignment(int $assignmentId): void
    {
        DB::table('user_role_assignments')->where('id', $assignmentId)->delete();
    }

    public function grantExtraPermission(int $userId, int $permissionId, ?int $unitId, int $grantedBy, ?string $expiresAt): array
    {
        $id = DB::table('user_extra_permissions')->insertGetId([
            'user_id' => $userId,
            'permission_id' => $permissionId,
            'unit_id' => $unitId,
            'granted_by' => $grantedBy,
            'expires_at' => $expiresAt,
            'created_at' => now(),
        ]);

        return [
            'id' => $id,
            'user_id' => $userId,
            'permission_id' => $permissionId,
            'unit_id' => $unitId,
            'granted_by' => $grantedBy,
            'expires_at' => $expiresAt,
        ];
    }

    public function findExtraPermission(int $grantId): ?object
    {
        return DB::table('user_extra_permissions')->where('id', $grantId)->first();
    }

    public function revokeExtraPermission(int $grantId): void
    {
        DB::table('user_extra_permissions')->where('id', $grantId)->delete();
    }

    public function resolveDefaultGrantorId(): ?int
    {
        $adminId = DB::table('user_role_assignments')
            ->join('roles', 'user_role_assignments.role_id', '=', 'roles.id')
            ->where('roles.code', 'ADMIN')
            ->value('user_role_assignments.user_id');

        if ($adminId !== null) {
            return (int) $adminId;
        }

        $firstUserId = DB::table('users')->whereNull('deleted_at')->orderBy('id')->value('id');

        return $firstUserId !== null ? (int) $firstUserId : null;
    }
}
