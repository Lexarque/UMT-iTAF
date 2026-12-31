<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Resources;

use App\Domains\MasterDataFacility\Models\StaffProfile;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StaffProfile */
final class StaffProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'staff_num' => $this->staff_num,
            'ic_num' => $this->ic_num ?? '',
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone_num' => $this->phone_num ?? '',
            'unit_code' => $this->unit->code ?? '',
            'programme_code' => $this->programme?->program_code,
            'employment_type' => $this->employment_type,
            'academic_position' => $this->academic_position,
            'admin_position' => $this->admin_position ?? 'Tiada',
            'expertise_area' => $this->expertise_area ?? '',
            'service_start_date' => self::formatDate($this->service_start_date),
            'retirement_date' => self::formatDate($this->retirement_date),
            'baseline_teaching_hours' => (float) $this->baseline_teaching_hours,
            'is_active' => (bool) $this->is_active,
            'updated_at' => self::formatDate($this->updated_at) !== '' ? self::formatDate($this->updated_at) : now()->toDateString(),
        ];
    }

    private static function formatDate(mixed $value): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        return is_string($value) && $value !== '' ? substr($value, 0, 10) : '';
    }
}
