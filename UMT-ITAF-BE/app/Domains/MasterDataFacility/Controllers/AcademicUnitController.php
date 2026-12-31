<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Domains\MasterDataFacility\Models\AcademicUnit;
use App\Domains\MasterDataFacility\Resources\AcademicUnitResource;
use App\Domains\MasterDataFacility\Services\OrganizationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class AcademicUnitController extends Controller
{
    public function __construct(
        private readonly OrganizationService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));

        return AcademicUnitResource::collection($this->service->paginateUnits($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'name_ms' => ['required', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'unit_type' => ['required', 'in:FACULTY,CENTRE,ADMIN,DEPT'],
            'parent_unit_code' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        $unit = $this->service->saveUnit($validated, null, $this->actorId($request), $request->ip());

        return (new AcademicUnitResource($unit))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(Request $request, AcademicUnit $unit): AcademicUnitResource
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'name_ms' => ['required', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'unit_type' => ['required', 'in:FACULTY,CENTRE,ADMIN,DEPT'],
            'parent_unit_code' => ['nullable', 'string', 'max:30'],
            'is_active' => ['boolean'],
        ]);

        return new AcademicUnitResource(
            $this->service->saveUnit($validated, $unit, $this->actorId($request), $request->ip()),
        );
    }

    public function destroy(Request $request, AcademicUnit $unit): Response
    {
        $this->service->deleteUnit($unit, $this->actorId($request), $request->ip());

        return response()->noContent();
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (int) $id : null;
    }
}
