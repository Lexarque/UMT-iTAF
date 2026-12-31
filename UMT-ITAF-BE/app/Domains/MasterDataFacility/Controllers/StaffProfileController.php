<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Domains\MasterDataFacility\Models\StaffProfile;
use App\Domains\MasterDataFacility\Resources\StaffProfileResource;
use App\Domains\MasterDataFacility\Services\OrganizationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class StaffProfileController extends Controller
{
    public function __construct(
        private readonly OrganizationService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));

        return StaffProfileResource::collection($this->service->paginateStaff($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'staff_num' => ['required', 'string', 'max:40'],
            'ic_num' => ['nullable', 'string', 'max:30'],
            'unit_code' => ['required', 'string', 'max:30'],
            'programme_code' => ['nullable', 'string', 'max:30'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone_num' => ['nullable', 'string', 'max:30'],
            'employment_type' => ['required', 'in:FULL_TIME,PART_TIME'],
            'academic_position' => ['required', 'string', 'max:80'],
            'admin_position' => ['nullable', 'string', 'max:80'],
            'expertise_area' => ['nullable', 'string', 'max:255'],
            'service_start_date' => ['nullable', 'date'],
            'retirement_date' => ['nullable', 'date'],
            'baseline_teaching_hours' => ['numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $staff = $this->service->saveStaff($validated, null, $this->actorId($request), $request->ip());

        return (new StaffProfileResource($staff))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(Request $request, StaffProfile $staff): StaffProfileResource
    {
        $validated = $request->validate([
            'staff_num' => ['required', 'string', 'max:40'],
            'ic_num' => ['nullable', 'string', 'max:30'],
            'unit_code' => ['required', 'string', 'max:30'],
            'programme_code' => ['nullable', 'string', 'max:30'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'phone_num' => ['nullable', 'string', 'max:30'],
            'employment_type' => ['required', 'in:FULL_TIME,PART_TIME'],
            'academic_position' => ['required', 'string', 'max:80'],
            'admin_position' => ['nullable', 'string', 'max:80'],
            'expertise_area' => ['nullable', 'string', 'max:255'],
            'service_start_date' => ['nullable', 'date'],
            'retirement_date' => ['nullable', 'date'],
            'baseline_teaching_hours' => ['numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        return new StaffProfileResource(
            $this->service->saveStaff($validated, $staff, $this->actorId($request), $request->ip()),
        );
    }

    public function destroy(Request $request, StaffProfile $staff): Response
    {
        $this->service->deleteStaff($staff, $this->actorId($request), $request->ip());

        return response()->noContent();
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (int) $id : null;
    }
}
