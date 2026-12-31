<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Domains\MasterDataFacility\Models\Room;
use App\Domains\MasterDataFacility\Resources\RoomResource;
use App\Domains\MasterDataFacility\Services\FacilityService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

final class RoomController extends Controller
{
    public function __construct(
        private readonly FacilityService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));

        return RoomResource::collection($this->service->paginateRooms($perPage));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'room_code' => ['required', 'string', 'max:30'],
            'room_name' => ['required', 'string', 'max:150'],
            'building_code' => ['required', 'string', 'max:30'],
            'owner_unit_code' => ['required', 'in:PPH,PPPL'],
            'room_type' => ['required', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $room = $this->service->saveRoom($validated, null, $this->actorId($request), $request->ip());

        return (new RoomResource($room))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(Request $request, Room $room): RoomResource
    {
        $validated = $request->validate([
            'room_code' => ['required', 'string', 'max:30'],
            'room_name' => ['required', 'string', 'max:150'],
            'building_code' => ['required', 'string', 'max:30'],
            'owner_unit_code' => ['required', 'in:PPH,PPPL'],
            'room_type' => ['required', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        return new RoomResource(
            $this->service->saveRoom($validated, $room, $this->actorId($request), $request->ip()),
        );
    }

    public function destroy(Request $request, Room $room): Response
    {
        $this->service->deleteRoom($room, $this->actorId($request), $request->ip());

        return response()->noContent();
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (int) $id : null;
    }
}
