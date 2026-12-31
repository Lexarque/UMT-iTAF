<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Domains\MasterDataFacility\Resources\AcademicSessionResource;
use App\Domains\MasterDataFacility\Resources\AcademicUnitResource;
use App\Domains\MasterDataFacility\Resources\BuildingResource;
use App\Domains\MasterDataFacility\Resources\CourseResource;
use App\Domains\MasterDataFacility\Resources\ProgrammeResource;
use App\Domains\MasterDataFacility\Resources\RoomResource;
use App\Domains\MasterDataFacility\Resources\StaffProfileResource;
use App\Domains\MasterDataFacility\Services\CurriculumService;
use App\Domains\MasterDataFacility\Services\FacilityService;
use App\Domains\MasterDataFacility\Services\OrganizationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns all Master Data collections in a single request via domain services.
 */
final class MasterDataBootstrapController extends Controller
{
    public function __construct(
        private readonly OrganizationService $organizationService,
        private readonly CurriculumService $curriculumService,
        private readonly FacilityService $facilityService,
        private readonly MasterAuditLogController $auditLogController,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $auditResponse = $this->auditLogController->index()->getData(true);
        $auditLogs = is_array($auditResponse) ? ($auditResponse['data'] ?? []) : [];

        return response()->json([
            'data' => [
                'units' => AcademicUnitResource::collection($this->organizationService->listUnits())->resolve($request),
                'staff' => StaffProfileResource::collection($this->organizationService->listStaff())->resolve($request),
                'sessions' => AcademicSessionResource::collection($this->curriculumService->listSessions())->resolve($request),
                'programmes' => ProgrammeResource::collection($this->curriculumService->listProgrammes())->resolve($request),
                'courses' => CourseResource::collection($this->curriculumService->listCourses())->resolve($request),
                'buildings' => BuildingResource::collection($this->facilityService->listBuildings())->resolve($request),
                'rooms' => RoomResource::collection($this->facilityService->listRooms())->resolve($request),
                'audit_logs' => $auditLogs,
            ],
        ]);
    }
}
