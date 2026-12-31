<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Services;

use App\Domains\MasterDataFacility\Models\AcademicSession;
use App\Domains\MasterDataFacility\Models\Course;
use App\Domains\MasterDataFacility\Models\Programme;
use App\Domains\MasterDataFacility\Repositories\Contracts\CurriculumRepositoryInterface;
use App\Domains\MasterDataFacility\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Shared\Enums\AuditAction;
use App\Shared\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CurriculumService
{
    public function __construct(
        private readonly CurriculumRepositoryInterface $curriculumRepository,
        private readonly OrganizationRepositoryInterface $organizationRepository,
        private readonly AuditLogService $auditLog,
    ) {}

    /** @return Collection<int, AcademicSession> */
    public function listSessions(): Collection
    {
        return $this->curriculumRepository->listSessions();
    }

    /** @return Collection<int, Programme> */
    public function listProgrammes(): Collection
    {
        return $this->curriculumRepository->listProgrammes();
    }

    /** @return LengthAwarePaginator<int, Programme> */
    public function paginateProgrammes(int $perPage = 15): LengthAwarePaginator
    {
        return $this->curriculumRepository->paginateProgrammes(max(1, min($perPage, 100)));
    }

    /** @param array<string, mixed> $data */
    public function saveProgramme(array $data, ?Programme $existing = null, ?int $actorId = null, ?string $ip = null): Programme
    {
        $code = strtoupper(trim((string) $data['program_code']));
        if ($this->curriculumRepository->programmeCodeExists($code, $existing?->getKey())) {
            throw ValidationException::withMessages(['program_code' => ["Programme code {$code} already exists."]]);
        }

        $unit = $this->organizationRepository->findUnitByCode(strtoupper(trim((string) $data['unit_code'])));
        if ($unit === null) {
            throw ValidationException::withMessages(['unit_code' => ['Selected faculty or centre was not found.']]);
        }

        $deptUnitId = null;
        if (! empty($data['department_unit_code'])) {
            $dept = $this->organizationRepository->findUnitByCode(strtoupper(trim((string) $data['department_unit_code'])));
            if ($dept === null) {
                throw ValidationException::withMessages(['department_unit_code' => ['Selected department was not found.']]);
            }
            $deptUnitId = (int) $dept->getKey();
        }

        $programmePayload = [
            'unit_id' => (int) $unit->getKey(),
            'department_unit_id' => $deptUnitId,
            'program_code' => $code,
            'name_ms' => trim((string) $data['name_ms']),
            'name_en' => isset($data['name_en']) && trim((string) $data['name_en']) !== '' ? trim((string) $data['name_en']) : null,
            'academic_level' => strtoupper(trim((string) $data['academic_level'])),
            'study_duration_long_semesters' => isset($data['study_duration_long_semesters']) ? (int) $data['study_duration_long_semesters'] : null,
            'study_duration_short_semesters' => isset($data['study_duration_short_semesters']) ? (int) $data['study_duration_short_semesters'] : null,
            'study_duration_years' => isset($data['study_duration_years']) ? (float) $data['study_duration_years'] : null,
            'status' => 'ACTIVE',
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        $existingValidFrom = $existing?->latestAccreditation?->valid_from;
        $validFrom = is_string($existingValidFrom) && $existingValidFrom !== ''
            ? substr($existingValidFrom, 0, 10)
            : now()->toDateString();

        $accreditationPayload = [
            'accreditation_ref' => strtoupper(trim((string) $data['accreditation_ref'])),
            'accreditation_body' => strtoupper(trim((string) ($data['accreditation_body'] ?? 'MQA'))),
            'accreditation_level' => strtoupper(trim((string) ($data['accreditation_level'] ?? 'FULL'))),
            'valid_from' => $validFrom,
            'valid_until' => ! empty($data['valid_until']) ? (string) $data['valid_until'] : null,
            'estimated_reaudit_date' => ! empty($data['estimated_reaudit_date']) ? (string) $data['estimated_reaudit_date'] : null,
        ];

        return DB::transaction(function () use ($existing, $programmePayload, $accreditationPayload, $actorId, $ip): Programme {
            $old = $existing?->toArray();
            $programme = $existing === null
                ? $this->curriculumRepository->createProgramme($programmePayload)
                : $this->curriculumRepository->updateProgramme($existing, $programmePayload);

            $this->curriculumRepository->upsertAccreditation($programme, $accreditationPayload);
            $programme->load(['unit:id,code', 'departmentUnit:id,code', 'latestAccreditation']);

            $this->auditLog->record(
                userId: $actorId,
                action: $existing === null ? AuditAction::Create : AuditAction::Update,
                entityType: 'programmes',
                entityId: (int) $programme->getKey(),
                oldValues: $old,
                newValues: $programme->toArray(),
                ipAddress: $ip,
            );

            return $programme;
        });
    }

    public function deleteProgramme(Programme $programme, ?int $actorId = null, ?string $ip = null): void
    {
        DB::transaction(function () use ($programme, $actorId, $ip): void {
            $old = $programme->toArray();
            $id = (int) $programme->getKey();
            $this->curriculumRepository->deleteProgramme($programme);
            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'programmes',
                entityId: $id,
                oldValues: $old,
                ipAddress: $ip,
            );
        });
    }

    /** @return Collection<int, Course> */
    public function listCourses(): Collection
    {
        return $this->curriculumRepository->listCourses();
    }

    /** @return LengthAwarePaginator<int, Course> */
    public function paginateCourses(int $perPage = 15): LengthAwarePaginator
    {
        return $this->curriculumRepository->paginateCourses(max(1, min($perPage, 100)));
    }

    /** @param array<string, mixed> $data */
    public function saveCourse(array $data, ?Course $existing = null, ?int $actorId = null, ?string $ip = null): Course
    {
        $code = strtoupper(trim((string) $data['course_code']));
        if ($this->curriculumRepository->courseCodeExists($code, $existing?->getKey())) {
            throw ValidationException::withMessages(['course_code' => ["Course code {$code} already exists."]]);
        }

        $unit = $this->organizationRepository->findUnitByCode(strtoupper(trim((string) $data['unit_code'])));
        if ($unit === null) {
            throw ValidationException::withMessages(['unit_code' => ['Selected owner unit was not found.']]);
        }

        $programmeId = null;
        if (! empty($data['programme_code'])) {
            $programme = $this->curriculumRepository->findProgrammeByCode(strtoupper(trim((string) $data['programme_code'])));
            if ($programme === null) {
                throw ValidationException::withMessages(['programme_code' => ['Selected programme was not found.']]);
            }
            $programmeId = (int) $programme->getKey();
        }

        $sessionId = null;
        if (! empty($data['first_offered_session_code'])) {
            $session = $this->curriculumRepository->findSessionByCode(trim((string) $data['first_offered_session_code']));
            if ($session === null) {
                throw ValidationException::withMessages(['first_offered_session_code' => ['Selected session was not found.']]);
            }
            $sessionId = (int) $session->getKey();
        }

        $payload = [
            'unit_id' => (int) $unit->getKey(),
            'programme_id' => $programmeId,
            'first_offered_session_id' => $sessionId,
            'course_code' => $code,
            'title_ms' => trim((string) $data['title_ms']),
            'title_en' => isset($data['title_en']) && trim((string) $data['title_en']) !== '' ? trim((string) $data['title_en']) : null,
            'credit_hours' => (float) $data['credit_hours'],
            'theory_credits' => (int) ($data['theory_credits'] ?? 0),
            'practical_credits' => (int) ($data['practical_credits'] ?? 0),
            'course_classification' => isset($data['course_classification']) && trim((string) $data['course_classification']) !== '' ? trim((string) $data['course_classification']) : null,
            'exam_hours' => isset($data['exam_hours']) ? (float) $data['exam_hours'] : null,
            'is_university_course' => (bool) ($data['is_university_course'] ?? false),
            'senate_reference' => isset($data['senate_reference']) && trim((string) $data['senate_reference']) !== '' ? trim((string) $data['senate_reference']) : null,
            'status' => strtoupper(trim((string) ($data['status'] ?? 'ACTIVE'))),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        return DB::transaction(function () use ($existing, $payload, $actorId, $ip): Course {
            $old = $existing?->toArray();
            $course = $existing === null
                ? $this->curriculumRepository->createCourse($payload)
                : $this->curriculumRepository->updateCourse($existing, $payload);

            $this->auditLog->record(
                userId: $actorId,
                action: $existing === null ? AuditAction::Create : AuditAction::Update,
                entityType: 'courses',
                entityId: (int) $course->getKey(),
                oldValues: $old,
                newValues: $course->toArray(),
                ipAddress: $ip,
            );

            return $course;
        });
    }

    public function deleteCourse(Course $course, ?int $actorId = null, ?string $ip = null): void
    {
        DB::transaction(function () use ($course, $actorId, $ip): void {
            $old = $course->toArray();
            $id = (int) $course->getKey();
            $this->curriculumRepository->deleteCourse($course);
            $this->auditLog->record(
                userId: $actorId,
                action: AuditAction::Delete,
                entityType: 'courses',
                entityId: $id,
                oldValues: $old,
                ipAddress: $ip,
            );
        });
    }
}
