<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Domains\MasterDataFacility\Models\Building;
use App\Domains\MasterDataFacility\Resources\BuildingResource;
use App\Domains\MasterDataFacility\Services\FacilityService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class BuildingController extends Controller
{
    public function __construct(
        private readonly FacilityService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));

        return BuildingResource::collection($this->service->paginateBuildings($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'owner_unit_code' => ['required', 'in:PPH,PPPL'],
            'is_active' => ['boolean'],
        ]);

        $building = $this->service->saveBuilding($validated, null, $this->actorId($request), $request->ip());

        return (new BuildingResource($building))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(Request $request, Building $building): BuildingResource
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'owner_unit_code' => ['required', 'in:PPH,PPPL'],
            'is_active' => ['boolean'],
        ]);

        return new BuildingResource(
            $this->service->saveBuilding($validated, $building, $this->actorId($request), $request->ip()),
        );
    }

    public function destroy(Request $request, Building $building): Response
    {
        $this->service->deleteBuilding($building, $this->actorId($request), $request->ip());

        return response()->noContent();
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (int) $id : null;
    }
}
