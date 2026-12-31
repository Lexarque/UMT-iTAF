<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Services;

use App\Domains\MasterDataFacility\Models\Building;
use App\Domains\MasterDataFacility\Models\Room;
use App\Domains\MasterDataFacility\Repositories\Contracts\FacilityRepositoryInterface;
use App\Domains\MasterDataFacility\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Shared\Enums\AuditAction;
use App\Shared\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FacilityService
{
    public function __construct(
        private readonly FacilityRepositoryInterface $facilityRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly AuditLogService $auditLog,
    ) {}

    /** @return Collection<int, Building> */
    public function listBuildings(): Collection
    {
        return $this->facilityRepository->listBuildings();
    }

    /** @return LengthAwarePaginator<int, Building> */
    public function paginateBuildings(int $perPage = 15): LengthAwarePaginator
    {
        return $this->facilityRepository->paginateBuildings(max(1, min($perPage, 100)));
    }

    /** @param array<string, mixed> $data */
    public function saveBuilding(array $data, ?Building $existing = null, ?int $actorId = null, ?string $ip = null): Building
    {
        $code = strtoupper(trim((string) $data['code']));
        if ($this->facilityRepository->buildingCodeExists($code, $existing?->getKey())) {
            throw ValidationException::withMessages(['code' => ["Building code {$code} already exists."]]);
        }

        $owner = $this->organizationRepository->findUnitByCode(strtoupper(trim((string) $data['owner_unit_code'])));
        if ($owner === null) {
            throw ValidationException::withMessages(['owner_unit_code' => ['Selected custodial unit was not found.']]);
        }

        $payload = [
            'code' => $code,
            'name' => trim((string) $data['name']),
            'owner_unit_id' => (int) $owner->getKey(),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        return DB::transaction(function () use ($existing, $payload, $actorId, $ip): Building {
            $old = $existing?->toArray();
            $building = $existing === null
                ? $this->facilityRepository->createBuilding($payload)
                : $this->facilityRepository->updateBuilding($existing, $payload);

            $this->auditLog->record(
                userId: $actorId,
                action: $existing === null ? AuditAction::Create : AuditAction::Update,
                entityType: 'buildings',
                entityId: (int) $building->getKey(),
                oldValues: $old,
                newValues: $building->toArray(),
                ipAddress: $ip,
            );

            return $building;
        });
    }

    public function deleteBuilding(Building $building, ?int $actorId = null, ?string $ip = null): void
    {
        DB::transaction(function () use ($building, $actorId, $ip): void {
            $old = $building->toArray();
            $id = (int) $building->getKey();
            $this->facilityRepository->deleteBuilding($building);
            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'buildings',
                entityId: $id,
                oldValues: $old,
                ipAddress: $ip,
            );
        });
    }

    /** @return Collection<int, Room> */
    public function listRooms(): Collection
    {
        return $this->facilityRepository->listRooms();
    }

    /** @return LengthAwarePaginator<int, Room> */
    public function paginateRooms(int $perPage = 15): LengthAwarePaginator
    {
        return $this->facilityRepository->paginateRooms(max(1, min($perPage, 100)));
    }

    /** @param array<string, mixed> $data */
    public function saveRoom(array $data, ?Room $existing = null, ?int $actorId = null, ?string $ip = null): Room
    {
        $roomCode = strtoupper(trim((string) $data['room_code']));
        if ($this->facilityRepository->roomCodeExists($roomCode, $existing?->getKey())) {
            throw ValidationException::withMessages(['room_code' => ["Room code {$roomCode} already exists."]]);
        }

        $building = $this->facilityRepository->findBuildingByCode(strtoupper(trim((string) $data['building_code'])));
        if ($building === null) {
            throw ValidationException::withMessages(['building_code' => ['Selected building was not found.']]);
        }

        $owner = $this->organizationRepository->findUnitByCode(strtoupper(trim((string) $data['owner_unit_code'])));
        if ($owner === null) {
            throw ValidationException::withMessages(['owner_unit_code' => ['Selected custodial unit was not found.']]);
        }

        $payload = [
            'building_id' => (int) $building->getKey(),
            'owner_unit_id' => (int) $owner->getKey(),
            'room_code' => $roomCode,
            'room_name' => trim((string) $data['room_name']),
            'room_type' => strtoupper(trim((string) $data['room_type'])),
            'capacity' => (int) $data['capacity'],
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        return DB::transaction(function () use ($existing, $payload, $actorId, $ip): Room {
            $old = $existing?->toArray();
            $room = $existing === null
                ? $this->facilityRepository->createRoom($payload)
                : $this->facilityRepository->updateRoom($existing, $payload);

            $this->auditLog->record(
                userId: $actorId,
                action: $existing === null ? AuditAction::Create : AuditAction::Update,
                entityType: 'rooms',
                entityId: (int) $room->getKey(),
                oldValues: $old,
                newValues: $room->toArray(),
                ipAddress: $ip,
            );

            return $room;
        });
    }

    public function deleteRoom(Room $room, ?int $actorId = null, ?string $ip = null): void
    {
        DB::transaction(function () use ($room, $actorId, $ip): void {
            $old = $room->toArray();
            $id = (int) $room->getKey();
            $this->facilityRepository->deleteRoom($room);
            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'rooms',
                entityId: $id,
                oldValues: $old,
                ipAddress: $ip,
            );
        });
    }
}
