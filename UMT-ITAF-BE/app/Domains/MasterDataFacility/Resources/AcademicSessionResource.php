<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Resources;

use App\Domains\MasterDataFacility\Models\AcademicSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AcademicSession */
final class AcademicSessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'session_code' => $this->session_code,
            'name' => $this->name,
            'session_year' => $this->session_year,
            'semester' => $this->semester,
            'academic_level' => $this->academic_level,
            'cohort_sequence' => $this->cohort_sequence,
            'source' => $this->source ?? '',
            'is_current' => (bool) $this->is_current,
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toDateString() ?? now()->toDateString(),
        ];
    }
}
