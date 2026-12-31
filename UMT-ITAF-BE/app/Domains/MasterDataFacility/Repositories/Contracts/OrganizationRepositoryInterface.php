<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Repositories\Contracts;

use App\Domains\MasterDataFacility\Models\AcademicUnit;
use App\Domains\MasterDataFacility\Models\StaffProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface OrganizationRepositoryInterface
{
    /** @return Collection<int, AcademicUnit> */
    public function listUnits(): Collection;

    /** @return LengthAwarePaginator<int, AcademicUnit> */
    public function paginateUnits(int $perPage = 15): LengthAwarePaginator;

    public function findUnitById(int $id): ?AcademicUnit;

    public function findUnitByCode(string $code): ?AcademicUnit;

    public function unitCodeExists(string $code, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createUnit(array $attributes): AcademicUnit;

    /** @param array<string, mixed> $attributes */
    public function updateUnit(AcademicUnit $unit, array $attributes): AcademicUnit;

    public function deleteUnit(AcademicUnit $unit): void;

    /** @return Collection<int, StaffProfile> */
    public function listStaff(): Collection;

    /** @return LengthAwarePaginator<int, StaffProfile> */
    public function paginateStaff(int $perPage = 15): LengthAwarePaginator;

    public function findStaffById(int $id): ?StaffProfile;

    public function staffNumExists(string $staffNum, ?int $ignoreId = null): bool;

    public function staffIcNumExists(string $icNum, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createStaff(array $attributes): StaffProfile;

    /** @param array<string, mixed> $attributes */
    public function updateStaff(StaffProfile $staff, array $attributes): StaffProfile;

    public function deleteStaff(StaffProfile $staff): void;
}
