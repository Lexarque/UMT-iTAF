<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Resources;

use App\Domains\MasterDataFacility\Models\AcademicUnit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AcademicUnit */
final class AcademicUnitResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'code' => $this->code,
            'name_ms' => $this->name_ms,
            'name_en' => $this->name_en ?? '',
            'description' => $this->description ?? '',
            'unit_type' => $this->unit_type,
            'parent_unit_code' => $this->parentUnit?->code,
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toDateString() ?? now()->toDateString(),
        ];
    }
}
