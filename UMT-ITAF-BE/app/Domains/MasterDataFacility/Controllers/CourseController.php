<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Domains\MasterDataFacility\Models\Course;
use App\Domains\MasterDataFacility\Resources\CourseResource;
use App\Domains\MasterDataFacility\Services\CurriculumService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class CourseController extends Controller
{
    public function __construct(
        private readonly CurriculumService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));

        return CourseResource::collection($this->service->paginateCourses($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'course_code' => ['required', 'string', 'max:30'],
            'title_ms' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'unit_code' => ['required', 'string', 'max:30'],
            'programme_code' => ['nullable', 'string', 'max:30'],
            'first_offered_session_code' => ['nullable', 'string', 'max:30'],
            'credit_hours' => ['required', 'numeric', 'gt:0'],
            'theory_credits' => ['integer', 'min:0'],
            'practical_credits' => ['integer', 'min:0'],
            'course_classification' => ['nullable', 'string', 'max:40'],
            'exam_hours' => ['nullable', 'numeric', 'min:0'],
            'is_university_course' => ['boolean'],
            'senate_reference' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:ACTIVE,ARCHIVED'],
            'is_active' => ['boolean'],
        ]);

        $course = $this->service->saveCourse($validated, null, $this->actorId($request), $request->ip());

        return (new CourseResource($course))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(Request $request, Course $course): CourseResource
    {
        $validated = $request->validate([
            'course_code' => ['required', 'string', 'max:30'],
            'title_ms' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'unit_code' => ['required', 'string', 'max:30'],
            'programme_code' => ['nullable', 'string', 'max:30'],
            'first_offered_session_code' => ['nullable', 'string', 'max:30'],
            'credit_hours' => ['required', 'numeric', 'gt:0'],
            'theory_credits' => ['integer', 'min:0'],
            'practical_credits' => ['integer', 'min:0'],
            'course_classification' => ['nullable', 'string', 'max:40'],
            'exam_hours' => ['nullable', 'numeric', 'min:0'],
            'is_university_course' => ['boolean'],
            'senate_reference' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:ACTIVE,ARCHIVED'],
            'is_active' => ['boolean'],
        ]);

        return new CourseResource(
            $this->service->saveCourse($validated, $course, $this->actorId($request), $request->ip()),
        );
    }

    public function destroy(Request $request, Course $course): Response
    {
        $this->service->deleteCourse($course, $this->actorId($request), $request->ip());

        return response()->noContent();
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (int) $id : null;
    }
}
