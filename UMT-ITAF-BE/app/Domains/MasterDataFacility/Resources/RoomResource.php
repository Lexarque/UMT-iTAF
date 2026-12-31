<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Resources;

use App\Domains\MasterDataFacility\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Room */
final class RoomResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'room_code' => $this->room_code,
            'room_name' => $this->room_name,
            'building_code' => $this->building->code ?? '',
            'owner_unit_code' => $this->ownerUnit->code ?? 'PPH',
            'room_type' => $this->room_type,
            'capacity' => (int) $this->capacity,
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toDateString() ?? now()->toDateString(),
        ];
    }
}
