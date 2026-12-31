<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Repositories\Contracts;

use App\Domains\MasterDataFacility\Models\Building;
use App\Domains\MasterDataFacility\Models\Room;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface FacilityRepositoryInterface
{
    /** @return Collection<int, Building> */
    public function listBuildings(): Collection;

    /** @return LengthAwarePaginator<int, Building> */
    public function paginateBuildings(int $perPage = 15): LengthAwarePaginator;

    public function findBuildingById(int $id): ?Building;

    public function findBuildingByCode(string $code): ?Building;

    public function buildingCodeExists(string $code, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createBuilding(array $attributes): Building;

    /** @param array<string, mixed> $attributes */
    public function updateBuilding(Building $building, array $attributes): Building;

    public function deleteBuilding(Building $building): void;

    /** @return Collection<int, Room> */
    public function listRooms(): Collection;

    /** @return LengthAwarePaginator<int, Room> */
    public function paginateRooms(int $perPage = 15): LengthAwarePaginator;

    public function findRoomById(int $id): ?Room;

    public function roomCodeExists(string $roomCode, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createRoom(array $attributes): Room;

    /** @param array<string, mixed> $attributes */
    public function updateRoom(Room $room, array $attributes): Room;

    public function deleteRoom(Room $room): void;
}
