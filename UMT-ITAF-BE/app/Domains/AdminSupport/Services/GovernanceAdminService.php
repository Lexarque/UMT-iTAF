<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Services;

use App\Domains\AdminSupport\Repositories\Contracts\AdminGovernanceRepositoryInterface;
use App\Shared\Enums\AuditAction;
use App\Shared\Services\AuditLogService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Manages PIC & signatory contacts, scoped expiring PED API clients,
 * and strictly read-only audit log queries (UC-01, FR-AD-02, FR-AD-03, NFR-07).
 */
final class GovernanceAdminService
{
    public function __construct(
        private readonly AdminGovernanceRepositoryInterface $governanceRepository,
        private readonly AuditLogService $auditLog,
    ) {}

    /**
     * @return array{units: array<int, array{id: int, code: string, name_ms: string, unit_type: string}>, staff: array<int, array{id: int, staff_num: string, full_name: string, unit_id: int}>}
     */
    public function options(): array
    {
        return [
            'units' => $this->governanceRepository->listUnitOptions(),
            'staff' => $this->governanceRepository->listStaffOptions(),
        ];
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function paginatePicContacts(int $perPage = 15, ?string $search = null): array
    {
        $paginator = $this->governanceRepository->paginatePicContacts(max(1, min($perPage, 100)), $search);

        $data = array_map(static fn (object $row): array => [
            'id' => (int) $row->id,
            'unit_id' => (int) $row->unit_id,
            'unit_code' => (string) $row->unit_code,
            'unit_name_ms' => (string) $row->unit_name_ms,
            'staff_profile_id' => $row->staff_profile_id !== null ? (int) $row->staff_profile_id : null,
            'staff_num' => $row->staff_num !== null ? (string) $row->staff_num : null,
            'staff_name' => $row->staff_name !== null ? (string) $row->staff_name : null,
            'user_id' => $row->user_id !== null ? (int) $row->user_id : null,
            'letter_signatory_name' => $row->letter_signatory_name !== null ? (string) $row->letter_signatory_name : null,
            'letter_signatory_position' => $row->letter_signatory_position !== null ? (string) $row->letter_signatory_position : null,
            'is_active' => (bool) $row->is_active,
            'updated_at' => substr((string) $row->updated_at, 0, 16),
        ], $paginator->items());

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
     * @param  array{unit_id: int, staff_profile_id?: ?int, user_id?: ?int, letter_signatory_name?: ?string, letter_signatory_position?: ?string, is_active?: bool}  $data
     */
    public function savePicContact(array $data, ?int $actorId = null, ?string $ipAddress = null): int
    {
        $payload = [
            'unit_id' => $data['unit_id'],
            'staff_profile_id' => $data['staff_profile_id'] ?? null,
            'user_id' => $data['user_id'] ?? null,
            'letter_signatory_name' => isset($data['letter_signatory_name']) && trim($data['letter_signatory_name']) !== ''
                ? trim($data['letter_signatory_name'])
                : null,
            'letter_signatory_position' => isset($data['letter_signatory_position']) && trim($data['letter_signatory_position']) !== ''
                ? trim($data['letter_signatory_position'])
                : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        return DB::transaction(function () use ($payload, $actorId, $ipAddress): int {
            $id = $this->governanceRepository->upsertPicContact($payload);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Update,
                entityType: 'pic_contacts',
                entityId: $id,
                newValues: $payload,
                ipAddress: $ipAddress,
            );

            return $id;
        });
    }

    /**
     * @return array{data: array<int, array<string, mixed>>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function paginateApiClients(int $perPage = 15): array
    {
        $paginator = $this->governanceRepository->paginateApiClients(max(1, min($perPage, 100)));

        $data = array_map(static function (object $row): array {
            $decodedScopes = is_string($row->scopes) ? json_decode($row->scopes, true) : $row->scopes;

            return [
                'id' => (int) $row->id,
                'name' => (string) $row->name,
                'owner_name' => (string) $row->owner_name,
                'owner_email' => (string) $row->owner_email,
                'scope_unit_id' => $row->scope_unit_id !== null ? (int) $row->scope_unit_id : null,
                'scope_unit_code' => $row->scope_unit_code !== null ? (string) $row->scope_unit_code : null,
                'scopes' => is_array($decodedScopes) ? array_values($decodedScopes) : [],
                'expires_at' => substr((string) $row->expires_at, 0, 10),
                'overlap_until' => $row->overlap_until !== null ? substr((string) $row->overlap_until, 0, 10) : null,
                'is_active' => (bool) $row->is_active,
                'last_used_at' => $row->last_used_at !== null ? substr((string) $row->last_used_at, 0, 16) : null,
                'updated_at' => substr((string) $row->updated_at, 0, 16),
            ];
        }, $paginator->items());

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
     * Generates a cryptographically secure token stored ONLY as a bcrypt hash.
     * The plain token is returned exactly once to the administrator.
     *
     * @param  array{name: string, owner_name: string, owner_email: string, scope_unit_id?: ?int, scopes: array<int, string>, expires_days?: int}  $data
     * @return array{id: int, plain_token: string, expires_at: string}
     */
    public function createApiClient(array $data, ?int $actorId = null, ?string $ipAddress = null): array
    {
        $plainToken = 'itaf_'.Str::random(40);
        $expiresDays = max(7, min((int) ($data['expires_days'] ?? 90), 365));
        $expiresAt = now()->addDays($expiresDays)->toDateTimeString();

        return DB::transaction(function () use ($data, $plainToken, $expiresAt, $actorId, $ipAddress): array {
            $id = $this->governanceRepository->createApiClient([
                'name' => trim($data['name']),
                'owner_name' => trim($data['owner_name']),
                'owner_email' => trim($data['owner_email']),
                'scope_unit_id' => $data['scope_unit_id'] ?? null,
                'token_hash' => Hash::make($plainToken),
                'scopes' => array_values($data['scopes']),
                'expires_at' => $expiresAt,
            ]);

            // Never record the plain token or hash in audit logs.
            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Create,
                entityType: 'api_clients',
                entityId: $id,
                newValues: [
                    'name' => trim($data['name']),
                    'owner_email' => trim($data['owner_email']),
                    'scopes' => array_values($data['scopes']),
                    'expires_at' => substr($expiresAt, 0, 10),
                ],
                ipAddress: $ipAddress,
            );

            return [
                'id' => $id,
                'plain_token' => $plainToken,
                'expires_at' => substr($expiresAt, 0, 10),
            ];
        });
    }

    /**
     * @return array{id: int, plain_token: string, expires_at: string, overlap_until: string}
     */
    public function rotateApiClient(int $id, int $overlapDays = 7, ?int $actorId = null, ?string $ipAddress = null): array
    {
        $existing = $this->governanceRepository->findApiClient($id);
        if ($existing === null) {
            throw new ModelNotFoundException('API client not found.');
        }

        $plainToken = 'itaf_'.Str::random(40);
        $expiresAt = now()->addDays(90)->toDateTimeString();
        $overlapUntil = now()->addDays(max(1, min($overlapDays, 30)))->toDateTimeString();

        return DB::transaction(function () use ($id, $plainToken, $expiresAt, $overlapUntil, $actorId, $ipAddress): array {
            $this->governanceRepository->rotateApiClientToken($id, Hash::make($plainToken), $expiresAt, $overlapUntil);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Update,
                entityType: 'api_clients',
                entityId: $id,
                newValues: [
                    'rotated' => true,
                    'expires_at' => substr($expiresAt, 0, 10),
                    'overlap_until' => substr($overlapUntil, 0, 10),
                ],
                ipAddress: $ipAddress,
            );

            return [
                'id' => $id,
                'plain_token' => $plainToken,
                'expires_at' => substr($expiresAt, 0, 10),
                'overlap_until' => substr($overlapUntil, 0, 10),
            ];
        });
    }

    public function setApiClientActive(int $id, bool $isActive, ?int $actorId = null, ?string $ipAddress = null): void
    {
        $existing = $this->governanceRepository->findApiClient($id);
        if ($existing === null) {
            throw new ModelNotFoundException('API client not found.');
        }

        DB::transaction(function () use ($id, $isActive, $actorId, $ipAddress): void {
            $this->governanceRepository->setApiClientActive($id, $isActive);

            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Update,
                entityType: 'api_clients',
                entityId: $id,
                newValues: ['is_active' => $isActive],
                ipAddress: $ipAddress,
            );
        });
    }

    /**
     * Strictly read-only paginated audit log feed (NFR-07).
     *
     * @return array{data: array<int, array<string, mixed>>, entity_types: array<int, string>, meta: array{current_page: int, last_page: int, per_page: int, total: int, from: ?int, to: ?int}}
     */
    public function paginateAuditLogs(
        int $perPage = 15,
        ?string $action = null,
        ?string $entityType = null,
        ?string $search = null,
    ): array {
        $paginator = $this->governanceRepository->paginateAuditLogs(
            max(1, min($perPage, 100)),
            $action,
            $entityType,
            $search,
        );

        $data = array_map(static function (object $row): array {
            $oldValues = is_string($row->old_values) ? json_decode($row->old_values, true) : $row->old_values;
            $newValues = is_string($row->new_values) ? json_decode($row->new_values, true) : $row->new_values;

            return [
                'id' => (int) $row->id,
                'user_id' => $row->user_id !== null ? (int) $row->user_id : null,
                'actor_name' => is_string($row->actor_name) && $row->actor_name !== '' ? $row->actor_name : 'Sistem',
                'actor_email' => $row->actor_email !== null ? (string) $row->actor_email : null,
                'action' => (string) $row->action,
                'entity_type' => (string) $row->entity_type,
                'entity_id' => (int) $row->entity_id,
                'old_values' => is_array($oldValues) ? $oldValues : null,
                'new_values' => is_array($newValues) ? $newValues : null,
                'ip_address' => $row->ip_address !== null ? (string) $row->ip_address : null,
                'created_at' => substr((string) $row->created_at, 0, 19),
            ];
        }, $paginator->items());

        return [
            'data' => $data,
            'entity_types' => $this->governanceRepository->listAuditEntityTypes(),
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
}
