<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Services;

use App\Domains\AdminSupport\Repositories\Contracts\AdminRbacRepositoryInterface;
use App\Shared\Enums\AuditAction;
use App\Shared\Services\AuditLogService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages unified RBAC role × permission matrix, user statuses, role assignments,
 * and extra per-user permission grants with append-only audit logs (UC-01, FR-AD-01).
 */
final class RbacAdminService
{
    public function __construct(
        private readonly AdminRbacRepositoryInterface $rbacRepository,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @return array{roles: array<int, array{id: int, code: string, name: string}>, permissions: array<int, array{id: int, code: string, module_group: string, description: string}>, matrix: array<int, array{role_id: int, permission_ids: array<int, int>}>}
     */
    public function getMatrix(): array
    {
        return [
            'roles' => $this->rbacRepository->listRoles(),
            'permissions' => $this->rbacRepository->listPermissions(),
            'matrix' => $this->rbacRepository->getRolePermissionMap(),
        ];
    }

    /**
     * @param  array<int, int>  $permissionIds
     * @return array{role_id: int, permission_ids: array<int, int>}
     */
    public function updateRolePermissions(int $roleId, array $permissionIds, ?int $actorId = null, ?string $ipAddress = null): array
    {
        if (! $this->rbacRepository->roleExists($roleId)) {
            throw new ModelNotFoundException('Role not found.');
        }

        return DB::transaction(function () use ($roleId, $permissionIds, $actorId, $ipAddress): array {
            $synced = $this->rbacRepository->syncRolePermissions($roleId, $permissionIds);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Update,
                entityType: 'role_permissions',
                entityId: $roleId,
                newValues: ['role_id' => $roleId, 'permission_ids' => $synced],
                ipAddress: $ipAddress,
            );

            return [
                'role_id' => $roleId,
                'permission_ids' => $synced,
            ];
        });
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function paginateUsers(int $perPage = 15, ?string $search = null): array
    {
        $paginator = $this->rbacRepository->paginateUsers(max(1, min($perPage, 100)), $search);
        $items = $paginator->items();
        $userIds = array_map(static fn (object $u): int => (int) $u->id, $items);

        $rolesMap = $this->rbacRepository->getRoleAssignmentsForUsers($userIds);
        $extrasMap = $this->rbacRepository->getExtraPermissionsForUsers($userIds);

        $data = array_map(static fn (object $user): array => [
            'id' => (int) $user->id,
            'name' => (string) $user->name,
            'email' => (string) $user->email,
            'is_active' => (bool) $user->is_active,
            'staff_profile_id' => $user->staff_profile_id !== null ? (int) $user->staff_profile_id : null,
            'staff_num' => $user->staff_num !== null ? (string) $user->staff_num : null,
            'roles' => $rolesMap[(int) $user->id] ?? [],
            'extra_permissions' => $extrasMap[(int) $user->id] ?? [],
            'created_at' => substr((string) $user->created_at, 0, 10),
        ], $items);

        return [
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }

    /**
     * @return array{id: int, name: string, email: string, is_active: bool}
     */
    public function updateUserStatus(int $userId, bool $isActive, ?int $actorId = null, ?string $ipAddress = null): array
    {
        return DB::transaction(function () use ($userId, $isActive, $actorId, $ipAddress): array {
            $updated = $this->rbacRepository->setUserActiveStatus($userId, $isActive);
            if ($updated === null) {
                throw new ModelNotFoundException('User not found.');
            }

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Update,
                entityType: 'users',
                entityId: $userId,
                newValues: ['is_active' => $isActive],
                ipAddress: $ipAddress,
            );

            return [
                'id' => (int) $updated->id,
                'name' => (string) $updated->name,
                'email' => (string) $updated->email,
                'is_active' => (bool) $updated->is_active,
            ];
        });
    }

    /**
     * @return array{id: int, user_id: int, role_id: int, unit_id: ?int}
     */
    public function assignRole(int $userId, int $roleId, ?int $unitId, ?int $actorId = null, ?string $ipAddress = null): array
    {
        return DB::transaction(function () use ($userId, $roleId, $unitId, $actorId, $ipAddress): array {
            $assignment = $this->rbacRepository->assignRole($userId, $roleId, $unitId);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Create,
                entityType: 'user_role_assignments',
                entityId: $assignment['id'],
                newValues: $assignment,
                ipAddress: $ipAddress,
            );

            return $assignment;
        });
    }

    public function removeRoleAssignment(int $assignmentId, ?int $actorId = null, ?string $ipAddress = null): void
    {
        DB::transaction(function () use ($assignmentId, $actorId, $ipAddress): void {
            $existing = $this->rbacRepository->findRoleAssignment($assignmentId);
            if ($existing === null) {
                throw new ModelNotFoundException('Role assignment not found.');
            }

            $this->rbacRepository->removeRoleAssignment($assignmentId);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'user_role_assignments',
                entityId: $assignmentId,
                oldValues: (array) $existing,
                ipAddress: $ipAddress,
            );
        });
    }

    /**
     * @return array{id: int, user_id: int, permission_id: int, unit_id: ?int, granted_by: int, expires_at: ?string}
     */
    public function grantExtraPermission(
        int $userId,
        int $permissionId,
        ?int $unitId,
        ?string $expiresAt,
        ?int $actorId = null,
        ?string $ipAddress = null,
    ): array {
        $grantorId = $actorId ?? $this->rbacRepository->resolveDefaultGrantorId();
        if ($grantorId === null) {
            throw ValidationException::withMessages([
                'granted_by' => ['No valid grantor user is available.'],
            ]);
        }

        return DB::transaction(function () use ($userId, $permissionId, $unitId, $expiresAt, $grantorId, $actorId, $ipAddress): array {
            $grant = $this->rbacRepository->grantExtraPermission(
                $userId,
                $permissionId,
                $unitId,
                $grantorId,
                $expiresAt !== null && trim($expiresAt) !== '' ? trim($expiresAt) : null,
            );

            $this->auditLog->record(
                userId: $actorId ?? $grantorId,
                action: AuditAction::Create,
                entityType: 'user_extra_permissions',
                entityId: $grant['id'],
                newValues: $grant,
                ipAddress: $ipAddress,
            );

            return $grant;
        });
    }

    public function revokeExtraPermission(int $grantId, ?int $actorId = null, ?string $ipAddress = null): void
    {
        DB::transaction(function () use ($grantId, $actorId, $ipAddress): void {
            $existing = $this->rbacRepository->findExtraPermission($grantId);
            if ($existing === null) {
                throw new ModelNotFoundException('Extra permission grant not found.');
            }

            $this->rbacRepository->revokeExtraPermission($grantId);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'user_extra_permissions',
                entityId: $grantId,
                oldValues: (array) $existing,
                ipAddress: $ipAddress,
            );
        });
    }
}
