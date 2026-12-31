<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AdminGovernanceRepositoryInterface
{
    /**
     * @return array<int, array{id: int, code: string, name_ms: string, unit_type: string}>
     */
    public function listUnitOptions(): array;

    /**
     * @return array<int, array{id: int, staff_num: string, full_name: string, unit_id: int}>
     */
    public function listStaffOptions(): array;

    /**
     * @return LengthAwarePaginator<int, object>
     */
    public function paginatePicContacts(int $perPage = 15, ?string $search = null): LengthAwarePaginator;

    /**
     * @param  array{unit_id: int, staff_profile_id: ?int, user_id: ?int, letter_signatory_name: ?string, letter_signatory_position: ?string, is_active: bool}  $attributes
     */
    public function upsertPicContact(array $attributes): int;

    /**
     * @return LengthAwarePaginator<int, object>
     */
    public function paginateApiClients(int $perPage = 15): LengthAwarePaginator;

    public function findApiClient(int $id): ?object;

    /**
     * @param  array{name: string, owner_name: string, owner_email: string, scope_unit_id: ?int, token_hash: string, scopes: array<int, string>, expires_at: string}  $attributes
     */
    public function createApiClient(array $attributes): int;

    public function rotateApiClientToken(int $id, string $tokenHash, string $expiresAt, string $overlapUntil): void;

    public function setApiClientActive(int $id, bool $isActive): void;

    /**
     * @return LengthAwarePaginator<int, object>
     */
    public function paginateAuditLogs(
        int $perPage = 15,
        ?string $action = null,
        ?string $entityType = null,
        ?string $search = null,
    ): LengthAwarePaginator;

    /**
     * @return array<int, string>
     */
    public function listAuditEntityTypes(): array;
}
