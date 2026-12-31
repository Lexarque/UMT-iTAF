<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AdminRbacRepositoryInterface
{
    /**
     * @return array<int, array{id: int, code: string, name: string}>
     */
    public function listRoles(): array;

    /**
     * @return array<int, array{id: int, code: string, module_group: string, description: string}>
     */
    public function listPermissions(): array;

    /**
     * @return array<int, array{role_id: int, permission_ids: array<int, int>}>
     */
    public function getRolePermissionMap(): array;

    public function roleExists(int $roleId): bool;

    /**
     * @param  array<int, int>  $permissionIds
     * @return array<int, int>
     */
    public function syncRolePermissions(int $roleId, array $permissionIds): array;

    /**
     * @return LengthAwarePaginator<int, object>
     */
    public function paginateUsers(int $perPage = 15, ?string $search = null): LengthAwarePaginator;

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array<int, array{id: int, role_id: int, role_code: string, role_name: string, unit_id: ?int, unit_code: ?string}>>
     */
    public function getRoleAssignmentsForUsers(array $userIds): array;

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array<int, array{id: int, permission_id: int, permission_code: string, unit_id: ?int, unit_code: ?string, granted_by_name: string, expires_at: ?string, created_at: string}>>
     */
    public function getExtraPermissionsForUsers(array $userIds): array;

    public function setUserActiveStatus(int $userId, bool $isActive): ?object;

    /**
     * @return array{id: int, user_id: int, role_id: int, unit_id: ?int}
     */
    public function assignRole(int $userId, int $roleId, ?int $unitId): array;

    public function findRoleAssignment(int $assignmentId): ?object;

    public function removeRoleAssignment(int $assignmentId): void;

    /**
     * @return array{id: int, user_id: int, permission_id: int, unit_id: ?int, granted_by: int, expires_at: ?string}
     */
    public function grantExtraPermission(int $userId, int $permissionId, ?int $unitId, int $grantedBy, ?string $expiresAt): array;

    public function findExtraPermission(int $grantId): ?object;

    public function revokeExtraPermission(int $grantId): void;

    public function resolveDefaultGrantorId(): ?int;
}
