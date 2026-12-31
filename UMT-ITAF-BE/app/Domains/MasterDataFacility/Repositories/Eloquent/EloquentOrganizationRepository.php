<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Repositories\Eloquent;

use App\Domains\MasterDataFacility\Models\AcademicUnit;
use App\Domains\MasterDataFacility\Models\StaffProfile;
use App\Domains\MasterDataFacility\Repositories\Contracts\OrganizationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

final class EloquentOrganizationRepository implements OrganizationRepositoryInterface
{
    public function listUnits(): Collection
    {
        return AcademicUnit::query()
            ->with('parentUnit:id,code')
            ->orderBy('unit_type')
            ->orderBy('code')
            ->get();
    }

    public function paginateUnits(int $perPage = 15): LengthAwarePaginator
    {
        return AcademicUnit::query()
            ->with('parentUnit:id,code')
            ->orderBy('unit_type')
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findUnitById(int $id): ?AcademicUnit
    {
        return AcademicUnit::query()->with('parentUnit:id,code')->find($id);
    }

    public function findUnitByCode(string $code): ?AcademicUnit
    {
        return AcademicUnit::query()->where('code', $code)->first();
    }

    public function unitCodeExists(string $code, ?int $ignoreId = null): bool
    {
        return AcademicUnit::query()
            ->where('code', $code)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createUnit(array $attributes): AcademicUnit
    {
        return AcademicUnit::query()->create($attributes)->load('parentUnit:id,code');
    }

    public function updateUnit(AcademicUnit $unit, array $attributes): AcademicUnit
    {
        $unit->update($attributes);

        return $unit->refresh()->load('parentUnit:id,code');
    }

    public function deleteUnit(AcademicUnit $unit): void
    {
        $unit->delete();
    }

    public function listStaff(): Collection
    {
        return StaffProfile::query()
            ->with(['unit:id,code', 'programme:id,program_code'])
            ->orderBy('staff_num')
            ->get();
    }

    public function paginateStaff(int $perPage = 15): LengthAwarePaginator
    {
        return StaffProfile::query()
            ->with(['unit:id,code', 'programme:id,program_code'])
            ->orderBy('staff_num')
            ->paginate($perPage);
    }

    public function findStaffById(int $id): ?StaffProfile
    {
        return StaffProfile::query()
            ->with(['unit:id,code', 'programme:id,program_code'])
            ->find($id);
    }

    public function staffNumExists(string $staffNum, ?int $ignoreId = null): bool
    {
        return StaffProfile::query()
            ->where('staff_num', $staffNum)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function staffIcNumExists(string $icNum, ?int $ignoreId = null): bool
    {
        return StaffProfile::query()
            ->where('ic_num', $icNum)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createStaff(array $attributes): StaffProfile
    {
        return StaffProfile::query()
            ->create($attributes)
            ->load(['unit:id,code', 'programme:id,program_code']);
    }

    public function updateStaff(StaffProfile $staff, array $attributes): StaffProfile
    {
        $staff->update($attributes);

        return $staff->refresh()->load(['unit:id,code', 'programme:id,program_code']);
    }

    public function deleteStaff(StaffProfile $staff): void
    {
        $staff->delete();
    }
}
