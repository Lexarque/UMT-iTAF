<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Resources;

use App\Domains\MasterDataFacility\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Course */
final class CourseResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'course_code' => $this->course_code,
            'title_ms' => $this->title_ms,
            'title_en' => $this->title_en ?? '',
            'unit_code' => $this->unit->code ?? '',
            'programme_code' => $this->programme?->program_code,
            'first_offered_session_code' => $this->firstOfferedSession?->session_code,
            'credit_hours' => (float) $this->credit_hours,
            'theory_credits' => (int) $this->theory_credits,
            'practical_credits' => (int) $this->practical_credits,
            'course_classification' => $this->course_classification ?? '',
            'exam_hours' => $this->exam_hours !== null ? (float) $this->exam_hours : null,
            'is_university_course' => (bool) $this->is_university_course,
            'senate_reference' => $this->senate_reference ?? '',
            'status' => $this->status,
            'is_active' => (bool) $this->is_active,
            'updated_at' => $this->updated_at?->toDateString() ?? now()->toDateString(),
        ];
    }
}
