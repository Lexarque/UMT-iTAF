<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Repositories\Eloquent;

use App\Domains\MasterDataFacility\Models\AcademicSession;
use App\Domains\MasterDataFacility\Models\AccreditationProfile;
use App\Domains\MasterDataFacility\Models\Course;
use App\Domains\MasterDataFacility\Models\Programme;
use App\Domains\MasterDataFacility\Repositories\Contracts\CurriculumRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

final class EloquentCurriculumRepository implements CurriculumRepositoryInterface
{
    public function listSessions(): Collection
    {
        return AcademicSession::query()
            ->orderByDesc('is_current')
            ->orderByDesc('cohort_sequence')
            ->orderByDesc('session_code')
            ->get();
    }

    public function findSessionByCode(string $sessionCode): ?AcademicSession
    {
        return AcademicSession::query()->where('session_code', $sessionCode)->first();
    }

    public function listProgrammes(): Collection
    {
        return Programme::query()
            ->with(['unit:id,code', 'departmentUnit:id,code', 'latestAccreditation'])
            ->orderBy('program_code')
            ->get();
    }

    public function paginateProgrammes(int $perPage = 15): LengthAwarePaginator
    {
        return Programme::query()
            ->with(['unit:id,code', 'departmentUnit:id,code', 'latestAccreditation'])
            ->orderBy('program_code')
            ->paginate($perPage);
    }

    public function findProgrammeById(int $id): ?Programme
    {
        return Programme::query()
            ->with(['unit:id,code', 'departmentUnit:id,code', 'latestAccreditation'])
            ->find($id);
    }

    public function findProgrammeByCode(string $programCode): ?Programme
    {
        return Programme::query()->where('program_code', $programCode)->first();
    }

    public function programmeCodeExists(string $programCode, ?int $ignoreId = null): bool
    {
        return Programme::query()
            ->where('program_code', $programCode)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createProgramme(array $attributes): Programme
    {
        return Programme::query()->create($attributes);
    }

    public function updateProgramme(Programme $programme, array $attributes): Programme
    {
        $programme->update($attributes);

        return $programme->refresh();
    }

    public function deleteProgramme(Programme $programme): void
    {
        $programme->delete();
    }

    public function upsertAccreditation(Programme $programme, array $attributes): AccreditationProfile
    {
        $existing = $programme->latestAccreditation()->first();
        if ($existing !== null) {
            $existing->update($attributes);

            return $existing->refresh();
        }

        return AccreditationProfile::query()->create(array_merge(
            ['programme_id' => $programme->getKey()],
            $attributes,
        ));
    }

    public function listCourses(): Collection
    {
        return Course::query()
            ->with(['unit:id,code', 'programme:id,program_code', 'firstOfferedSession:id,session_code'])
            ->orderBy('course_code')
            ->get();
    }

    public function paginateCourses(int $perPage = 15): LengthAwarePaginator
    {
        return Course::query()
            ->with(['unit:id,code', 'programme:id,program_code', 'firstOfferedSession:id,session_code'])
            ->orderBy('course_code')
            ->paginate($perPage);
    }

    public function findCourseById(int $id): ?Course
    {
        return Course::query()
            ->with(['unit:id,code', 'programme:id,program_code', 'firstOfferedSession:id,session_code'])
            ->find($id);
    }

    public function courseCodeExists(string $courseCode, ?int $ignoreId = null): bool
    {
        return Course::query()
            ->where('course_code', $courseCode)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    public function createCourse(array $attributes): Course
    {
        return Course::query()
            ->create($attributes)
            ->load(['unit:id,code', 'programme:id,program_code', 'firstOfferedSession:id,session_code']);
    }

    public function updateCourse(Course $course, array $attributes): Course
    {
        $course->update($attributes);

        return $course->refresh()->load(['unit:id,code', 'programme:id,program_code', 'firstOfferedSession:id,session_code']);
    }

    public function deleteCourse(Course $course): void
    {
        $course->delete();
    }
}
