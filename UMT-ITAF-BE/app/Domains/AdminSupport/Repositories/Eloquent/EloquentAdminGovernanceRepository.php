<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Repositories\Eloquent;

use App\Domains\AdminSupport\Repositories\Contracts\AdminGovernanceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class EloquentAdminGovernanceRepository implements AdminGovernanceRepositoryInterface
{
    public function listUnitOptions(): array
    {
        return DB::table('academic_units')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->orderBy('unit_type')
            ->orderBy('code')
            ->get(['id', 'code', 'name_ms', 'unit_type'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'code' => (string) $row->code,
                'name_ms' => (string) $row->name_ms,
                'unit_type' => (string) $row->unit_type,
            ])
            ->values()
            ->all();
    }

    public function listStaffOptions(): array
    {
        return DB::table('staff_profiles')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get(['id', 'staff_num', 'full_name', 'unit_id'])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'staff_num' => (string) $row->staff_num,
                'full_name' => (string) $row->full_name,
                'unit_id' => (int) $row->unit_id,
            ])
            ->values()
            ->all();
    }

    public function paginatePicContacts(int $perPage = 15, ?string $search = null): LengthAwarePaginator
    {
        $trimmed = $search !== null ? trim($search) : '';

        return DB::table('pic_contacts')
            ->join('academic_units', 'pic_contacts.unit_id', '=', 'academic_units.id')
            ->leftJoin('staff_profiles', 'pic_contacts.staff_profile_id', '=', 'staff_profiles.id')
            ->whereNull('pic_contacts.deleted_at')
            ->when($trimmed !== '', static function ($query) use ($trimmed): void {
                $like = "%{$trimmed}%";
                $query->where(static function ($nested) use ($like): void {
                    $nested->where('academic_units.code', 'like', $like)
                        ->orWhere('academic_units.name_ms', 'like', $like)
                        ->orWhere('pic_contacts.letter_signatory_name', 'like', $like);
                });
            })
            ->orderBy('academic_units.code')
            ->paginate($perPage, [
                'pic_contacts.id',
                'pic_contacts.unit_id',
                'academic_units.code as unit_code',
                'academic_units.name_ms as unit_name_ms',
                'pic_contacts.staff_profile_id',
                'staff_profiles.staff_num',
                'staff_profiles.full_name as staff_name',
                'pic_contacts.user_id',
                'pic_contacts.letter_signatory_name',
                'pic_contacts.letter_signatory_position',
                'pic_contacts.is_active',
                'pic_contacts.updated_at',
            ]);
    }

    public function upsertPicContact(array $attributes): int
    {
        $now = now();
        $existingId = DB::table('pic_contacts')
            ->where('unit_id', $attributes['unit_id'])
            ->value('id');

        if ($existingId !== null) {
            DB::table('pic_contacts')->where('id', $existingId)->update([
                'staff_profile_id' => $attributes['staff_profile_id'],
                'user_id' => $attributes['user_id'],
                'letter_signatory_name' => $attributes['letter_signatory_name'],
                'letter_signatory_position' => $attributes['letter_signatory_position'],
                'is_active' => $attributes['is_active'],
                'deleted_at' => null,
                'updated_at' => $now,
            ]);

            return (int) $existingId;
        }

        return DB::table('pic_contacts')->insertGetId([
            'unit_id' => $attributes['unit_id'],
            'staff_profile_id' => $attributes['staff_profile_id'],
            'user_id' => $attributes['user_id'],
            'letter_signatory_name' => $attributes['letter_signatory_name'],
            'letter_signatory_position' => $attributes['letter_signatory_position'],
            'letter_signature_path' => null,
            'is_active' => $attributes['is_active'],
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function paginateApiClients(int $perPage = 15): LengthAwarePaginator
    {
        return DB::table('api_clients')
            ->leftJoin('academic_units', 'api_clients.scope_unit_id', '=', 'academic_units.id')
            ->orderByDesc('api_clients.id')
            ->paginate($perPage, [
                'api_clients.id',
                'api_clients.name',
                'api_clients.owner_name',
                'api_clients.owner_email',
                'api_clients.scope_unit_id',
                'academic_units.code as scope_unit_code',
                'api_clients.scopes',
                'api_clients.expires_at',
                'api_clients.overlap_until',
                'api_clients.is_active',
                'api_clients.last_used_at',
                'api_clients.updated_at',
            ]);
    }

    public function findApiClient(int $id): ?object
    {
        return DB::table('api_clients')->where('id', $id)->first();
    }

    public function createApiClient(array $attributes): int
    {
        $now = now();

        return DB::table('api_clients')->insertGetId([
            'name' => $attributes['name'],
            'owner_name' => $attributes['owner_name'],
            'owner_email' => $attributes['owner_email'],
            'scope_unit_id' => $attributes['scope_unit_id'],
            'token_hash' => $attributes['token_hash'],
            'scopes' => json_encode($attributes['scopes']),
            'expires_at' => $attributes['expires_at'],
            'overlap_until' => null,
            'is_active' => true,
            'last_used_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function rotateApiClientToken(int $id, string $tokenHash, string $expiresAt, string $overlapUntil): void
    {
        DB::table('api_clients')->where('id', $id)->update([
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'overlap_until' => $overlapUntil,
            'updated_at' => now(),
        ]);
    }

    public function setApiClientActive(int $id, bool $isActive): void
    {
        DB::table('api_clients')->where('id', $id)->update([
            'is_active' => $isActive,
            'updated_at' => now(),
        ]);
    }

    public function paginateAuditLogs(
        int $perPage = 15,
        ?string $action = null,
        ?string $entityType = null,
        ?string $search = null,
    ): LengthAwarePaginator {
        $trimmed = $search !== null ? trim($search) : '';

        return DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->when($action !== null && $action !== '', static fn ($q) => $q->where('audit_logs.action', strtoupper($action)))
            ->when($entityType !== null && $entityType !== '', static fn ($q) => $q->where('audit_logs.entity_type', $entityType))
            ->when($trimmed !== '', static function ($query) use ($trimmed): void {
                $like = "%{$trimmed}%";
                $query->where(static function ($nested) use ($like): void {
                    $nested->where('users.name', 'like', $like)
                        ->orWhere('audit_logs.entity_type', 'like', $like)
                        ->orWhere('audit_logs.action', 'like', $like)
                        ->orWhere('audit_logs.ip_address', 'like', $like);
                });
            })
            ->orderByDesc('audit_logs.id')
            ->paginate($perPage, [
                'audit_logs.id',
                'audit_logs.user_id',
                'users.name as actor_name',
                'users.email as actor_email',
                'audit_logs.action',
                'audit_logs.entity_type',
                'audit_logs.entity_id',
                'audit_logs.old_values',
                'audit_logs.new_values',
                'audit_logs.ip_address',
                'audit_logs.created_at',
            ]);
    }

    public function listAuditEntityTypes(): array
    {
        return DB::table('audit_logs')
            ->distinct()
            ->orderBy('entity_type')
            ->pluck('entity_type')
            ->map(static fn (mixed $v): string => (string) $v)
            ->values()
            ->all();
    }
}
