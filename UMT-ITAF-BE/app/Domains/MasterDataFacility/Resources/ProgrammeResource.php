<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Resources;

use App\Domains\MasterDataFacility\Models\AccreditationProfile;
use App\Domains\MasterDataFacility\Models\Programme;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Programme */
final class ProgrammeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $acc = $this->resource->latestAccreditation;
        $hasAcc = $acc instanceof AccreditationProfile;

        return [
            'id' => (int) $this->id,
            'program_code' => $this->program_code,
            'name_ms' => $this->name_ms,
            'name_en' => $this->name_en ?? '',
            'unit_code' => $this->unit->code ?? '',
            'department_unit_code' => $this->departmentUnit?->code,
            'academic_level' => $this->academic_level,
            'study_duration_long_semesters' => $this->study_duration_long_semesters,
            'study_duration_short_semesters' => $this->study_duration_short_semesters,
            'study_duration_years' => $this->study_duration_years !== null ? (float) $this->study_duration_years : null,
            'accreditation_ref' => $hasAcc ? $acc->accreditation_ref : '',
            'accreditation_body' => $hasAcc ? $acc->accreditation_body : 'MQA',
            'accreditation_level' => $hasAcc ? $acc->accreditation_level : 'DEVELOPMENT',
            'valid_until' => $hasAcc ? self::formatDate($acc->valid_until) : '',
            'estimated_reaudit_date' => $hasAcc ? self::formatDate($acc->estimated_reaudit_date) : '',
            'is_active' => (bool) $this->is_active,
            'updated_at' => self::formatDate($this->updated_at) !== '' ? self::formatDate($this->updated_at) : now()->toDateString(),
        ];
    }

    private static function formatDate(mixed $value): string
    {
        return is_string($value) && $value !== '' ? substr($value, 0, 10) : ($value instanceof \DateTimeInterface ? $value->format('Y-m-d') : '');
    }
}
