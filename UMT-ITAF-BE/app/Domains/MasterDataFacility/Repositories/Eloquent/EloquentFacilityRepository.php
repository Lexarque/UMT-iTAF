<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Repositories\Eloquent;

use App\Domains\MasterDataFacility\Models\Building;
use App\Domains\MasterDataFacility\Models\Room;
use App\Domains\MasterDataFacility\Repositories\Contracts\FacilityRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

final class EloquentFacilityRepository implements FacilityRepositoryInterface
{
    public function listBuildings(): Collection
    {
        return Building::query()
            ->with('ownerUnit:id,code')
            ->orderBy('code')
            ->get();
    }

    public function paginateBuildings(int $perPage = 15): LengthAwarePaginator
    {
        return Building::query()
            ->with('ownerUnit:id,code')
            ->orderBy('code')
            ->paginate($perPage);
    }

    public function findBuildingById(int $id): ?Building
    {
        return Building::query()->with('ownerUnit:id,code')->find($id);
    }

    public function findBuildingByCode(string $code): ?Building
    {
        return Building::query()->where('code', $code)->first();
    }

    public function buildingCodeExists(string $code, ?int $ignoreId = null): bool
    {
        return Building::query()
            ->where('code', $code)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createBuilding(array $attributes): Building
    {
        return Building::query()->create($attributes)->load('ownerUnit:id,code');
    }

    public function updateBuilding(Building $building, array $attributes): Building
    {
        $building->update($attributes);

        return $building->refresh()->load('ownerUnit:id,code');
    }

    public function deleteBuilding(Building $building): void
    {
        $building->delete();
    }

    public function listRooms(): Collection
    {
        return Room::query()
            ->with(['building:id,code', 'ownerUnit:id,code'])
            ->orderBy('room_code')
            ->get();
    }

    public function paginateRooms(int $perPage = 15): LengthAwarePaginator
    {
        return Room::query()
            ->with(['building:id,code', 'ownerUnit:id,code'])
            ->orderBy('room_code')
            ->paginate($perPage);
    }

    public function findRoomById(int $id): ?Room
    {
        return Room::query()->with(['building:id,code', 'ownerUnit:id,code'])->find($id);
    }

    public function roomCodeExists(string $roomCode, ?int $ignoreId = null): bool
    {
        return Room::query()
            ->where('room_code', $roomCode)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createRoom(array $attributes): Room
    {
        return Room::query()
            ->create($attributes)
            ->load(['building:id,code', 'ownerUnit:id,code']);
    }

    public function updateRoom(Room $room, array $attributes): Room
    {
        $room->update($attributes);

        return $room->refresh()->load(['building:id,code', 'ownerUnit:id,code']);
    }

    public function deleteRoom(Room $room): void
    {
        $room->delete();
    }
}
