<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Resources;

use App\Domains\MasterDataFacility\Models\Building;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Building */
final class BuildingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'owner_unit_code' => $this->ownerUnit->code ?? 'PPH',
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toDateString() ?? now()->toDateString(),
        ];
    }
}
