<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Services;

use App\Domains\MasterDataFacility\Models\AcademicUnit;
use App\Domains\MasterDataFacility\Models\StaffProfile;
use App\Domains\MasterDataFacility\Repositories\Contracts\CurriculumRepositoryInterface;
use App\Domains\MasterDataFacility\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Shared\Enums\AuditAction;
use App\Shared\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrganizationService
{
    public function __construct(
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly CurriculumRepositoryInterface $curriculumRepository,
        private readonly AuditLogService $auditLog,
    ) {}

    /** @return Collection<int, AcademicUnit> */
    public function listUnits(): Collection
    {
        return $this->organizationRepository->listUnits();
    }

    /** @return LengthAwarePaginator<int, AcademicUnit> */
    public function paginateUnits(int $perPage = 15): LengthAwarePaginator
    {
        return $this->organizationRepository->paginateUnits(max(1, min($perPage, 100)));
    }

    /** @param array<string, mixed> $data */
    public function saveUnit(array $data, ?AcademicUnit $existing = null, ?int $actorId = null, ?string $ip = null): AcademicUnit
    {
        $code = strtoupper(trim((string) $data['code']));
        if ($this->organizationRepository->unitCodeExists($code, $existing?->getKey())) {
            throw ValidationException::withMessages(['code' => ["Unit code {$code} already exists."]]);
        }

        $parentId = null;
        if (! empty($data['parent_unit_code'])) {
            $parent = $this->organizationRepository->findUnitByCode(strtoupper(trim((string) $data['parent_unit_code'])));
            if ($parent === null) {
                throw ValidationException::withMessages(['parent_unit_code' => ['Selected parent unit was not found.']]);
            }
            $parentId = (int) $parent->getKey();
        }

        $payload = [
            'code' => $code,
            'name_ms' => trim((string) $data['name_ms']),
            'name_en' => isset($data['name_en']) && trim((string) $data['name_en']) !== '' ? trim((string) $data['name_en']) : null,
            'description' => isset($data['description']) && trim((string) $data['description']) !== '' ? trim((string) $data['description']) : null,
            'unit_type' => strtoupper(trim((string) $data['unit_type'])),
            'parent_unit_id' => $parentId,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        return DB::transaction(function () use ($existing, $payload, $actorId, $ip): AcademicUnit {
            $old = $existing?->toArray();
            $unit = $existing === null
                ? $this->organizationRepository->createUnit($payload)
                : $this->organizationRepository->updateUnit($existing, $payload);

            $this->auditLog->record(
                userId: $actorId,
                action: $existing === null ? AuditAction::Create : AuditAction::Update,
                entityType: 'academic_units',
                entityId: (int) $unit->getKey(),
                oldValues: $old,
                newValues: $unit->toArray(),
                ipAddress: $ip,
            );

            return $unit;
        });
    }

    public function deleteUnit(AcademicUnit $unit, ?int $actorId = null, ?string $ip = null): void
    {
        DB::transaction(function () use ($unit, $actorId, $ip): void {
            $old = $unit->toArray();
            $id = (int) $unit->getKey();
            $this->organizationRepository->deleteUnit($unit);
            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'academic_units',
                entityId: $id,
                oldValues: $old,
                ipAddress: $ip,
            );
        });
    }

    /** @return Collection<int, StaffProfile> */
    public function listStaff(): Collection
    {
        return $this->organizationRepository->listStaff();
    }

    /** @return LengthAwarePaginator<int, StaffProfile> */
    public function paginateStaff(int $perPage = 15): LengthAwarePaginator
    {
        return $this->organizationRepository->paginateStaff(max(1, min($perPage, 100)));
    }

    /** @param array<string, mixed> $data */
    public function saveStaff(array $data, ?StaffProfile $existing = null, ?int $actorId = null, ?string $ip = null): StaffProfile
    {
        $staffNum = strtoupper(trim((string) $data['staff_num']));
        if ($this->organizationRepository->staffNumExists($staffNum, $existing?->getKey())) {
            throw ValidationException::withMessages(['staff_num' => ["Staff number {$staffNum} already exists."]]);
        }

        $icNum = isset($data['ic_num']) && trim((string) $data['ic_num']) !== '' ? trim((string) $data['ic_num']) : null;
        if ($icNum !== null && $this->organizationRepository->staffIcNumExists($icNum, $existing?->getKey())) {
            throw ValidationException::withMessages(['ic_num' => ["IC number {$icNum} is already assigned to another staff profile."]]);
        }

        $unit = $this->organizationRepository->findUnitByCode(strtoupper(trim((string) $data['unit_code'])));
        if ($unit === null) {
            throw ValidationException::withMessages(['unit_code' => ['Selected unit was not found.']]);
        }

        $programmeId = null;
        if (! empty($data['programme_code'])) {
            $programme = $this->curriculumRepository->findProgrammeByCode(strtoupper(trim((string) $data['programme_code'])));
            if ($programme === null) {
                throw ValidationException::withMessages(['programme_code' => ['Selected programme was not found.']]);
            }
            $programmeId = (int) $programme->getKey();
        }

        $payload = [
            'staff_num' => $staffNum,
            'ic_num' => $icNum,
            'unit_id' => (int) $unit->getKey(),
            'programme_id' => $programmeId,
            'full_name' => trim((string) $data['full_name']),
            'email' => trim((string) $data['email']),
            'phone_num' => isset($data['phone_num']) && trim((string) $data['phone_num']) !== '' ? trim((string) $data['phone_num']) : null,
            'employment_type' => strtoupper(trim((string) $data['employment_type'])),
            'academic_position' => trim((string) $data['academic_position']),
            'admin_position' => isset($data['admin_position']) && trim((string) $data['admin_position']) !== '' ? trim((string) $data['admin_position']) : null,
            'expertise_area' => isset($data['expertise_area']) && trim((string) $data['expertise_area']) !== '' ? trim((string) $data['expertise_area']) : null,
            'service_start_date' => ! empty($data['service_start_date']) ? (string) $data['service_start_date'] : null,
            'retirement_date' => ! empty($data['retirement_date']) ? (string) $data['retirement_date'] : null,
            'baseline_teaching_hours' => (float) ($data['baseline_teaching_hours'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        return DB::transaction(function () use ($existing, $payload, $actorId, $ip): StaffProfile {
            $old = $existing?->toArray();
            $staff = $existing === null
                ? $this->organizationRepository->createStaff($payload)
                : $this->organizationRepository->updateStaff($existing, $payload);

            $this->auditLog->record(
                userId: $actorId,
                action: $existing === null ? AuditAction::Create : AuditAction::Update,
                entityType: 'staff_profiles',
                entityId: (int) $staff->getKey(),
                oldValues: $old,
                newValues: $staff->toArray(),
                ipAddress: $ip,
            );

            return $staff;
        });
    }

    public function deleteStaff(StaffProfile $staff, ?int $actorId = null, ?string $ip = null): void
    {
        DB::transaction(function () use ($staff, $actorId, $ip): void {
            $old = $staff->toArray();
            $id = (int) $staff->getKey();
            $this->organizationRepository->deleteStaff($staff);
            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'staff_profiles',
                entityId: $id,
                oldValues: $old,
                ipAddress: $ip,
            );
        });
    }
}
