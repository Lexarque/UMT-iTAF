<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Domains\MasterDataFacility\Models\Programme;
use App\Domains\MasterDataFacility\Resources\ProgrammeResource;
use App\Domains\MasterDataFacility\Services\CurriculumService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class ProgrammeController extends Controller
{
    public function __construct(
        private readonly CurriculumService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));

        return ProgrammeResource::collection($this->service->paginateProgrammes($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'program_code' => ['required', 'string', 'max:30'],
            'name_ms' => ['required', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'unit_code' => ['required', 'string', 'max:30'],
            'department_unit_code' => ['nullable', 'string', 'max:30'],
            'academic_level' => ['required', 'string', 'max:30'],
            'study_duration_long_semesters' => ['nullable', 'integer', 'min:0'],
            'study_duration_short_semesters' => ['nullable', 'integer', 'min:0'],
            'study_duration_years' => ['nullable', 'numeric', 'min:0.5'],
            'accreditation_ref' => ['required', 'string', 'max:80'],
            'accreditation_body' => ['nullable', 'string', 'max:50'],
            'accreditation_level' => ['required', 'in:FULL,PROVISIONAL,SCREENING,DEVELOPMENT'],
            'valid_until' => ['nullable', 'date'],
            'estimated_reaudit_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        $programme = $this->service->saveProgramme($validated, null, $this->actorId($request), $request->ip());

        return (new ProgrammeResource($programme))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(Request $request, Programme $programme): ProgrammeResource
    {
        $validated = $request->validate([
            'program_code' => ['required', 'string', 'max:30'],
            'name_ms' => ['required', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'unit_code' => ['required', 'string', 'max:30'],
            'department_unit_code' => ['nullable', 'string', 'max:30'],
            'academic_level' => ['required', 'string', 'max:30'],
            'study_duration_long_semesters' => ['nullable', 'integer', 'min:0'],
            'study_duration_short_semesters' => ['nullable', 'integer', 'min:0'],
            'study_duration_years' => ['nullable', 'numeric', 'min:0.5'],
            'accreditation_ref' => ['required', 'string', 'max:80'],
            'accreditation_body' => ['nullable', 'string', 'max:50'],
            'accreditation_level' => ['required', 'in:FULL,PROVISIONAL,SCREENING,DEVELOPMENT'],
            'valid_until' => ['nullable', 'date'],
            'estimated_reaudit_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        return new ProgrammeResource(
            $this->service->saveProgramme($validated, $programme, $this->actorId($request), $request->ip()),
        );
    }

    public function destroy(Request $request, Programme $programme): Response
    {
        $this->service->deleteProgramme($programme, $this->actorId($request), $request->ip());

        return response()->noContent();
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (int) $id : null;
    }
}
