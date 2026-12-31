<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Repositories\Contracts;

use App\Domains\MasterDataFacility\Models\AcademicSession;
use App\Domains\MasterDataFacility\Models\AccreditationProfile;
use App\Domains\MasterDataFacility\Models\Course;
use App\Domains\MasterDataFacility\Models\Programme;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CurriculumRepositoryInterface
{
    /** @return Collection<int, AcademicSession> */
    public function listSessions(): Collection;

    public function findSessionByCode(string $sessionCode): ?AcademicSession;

    /** @return Collection<int, Programme> */
    public function listProgrammes(): Collection;

    /** @return LengthAwarePaginator<int, Programme> */
    public function paginateProgrammes(int $perPage = 15): LengthAwarePaginator;

    public function findProgrammeById(int $id): ?Programme;

    public function findProgrammeByCode(string $programCode): ?Programme;

    public function programmeCodeExists(string $programCode, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createProgramme(array $attributes): Programme;

    /** @param array<string, mixed> $attributes */
    public function updateProgramme(Programme $programme, array $attributes): Programme;

    public function deleteProgramme(Programme $programme): void;

    /** @param array<string, mixed> $attributes */
    public function upsertAccreditation(Programme $programme, array $attributes): AccreditationProfile;

    /** @return Collection<int, Course> */
    public function listCourses(): Collection;

    /** @return LengthAwarePaginator<int, Course> */
    public function paginateCourses(int $perPage = 15): LengthAwarePaginator;

    public function findCourseById(int $id): ?Course;

    public function courseCodeExists(string $courseCode, ?int $ignoreId = null): bool;

    /** @param array<string, mixed> $attributes */
    public function createCourse(array $attributes): Course;

    /** @param array<string, mixed> $attributes */
    public function updateCourse(Course $course, array $attributes): Course;

    public function deleteCourse(Course $course): void;
}
