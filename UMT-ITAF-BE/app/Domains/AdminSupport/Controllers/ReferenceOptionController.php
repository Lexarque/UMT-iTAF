<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Controllers;

use App\Domains\AdminSupport\Models\ReferenceOption;
use App\Domains\AdminSupport\Requests\StoreReferenceOptionRequest;
use App\Domains\AdminSupport\Resources\ReferenceOptionResource;
use App\Domains\AdminSupport\Services\ReferenceOptionService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Thin HTTP controller following Repository -> Service -> Controller (SDD Chapter 2).
 */
final class ReferenceOptionController extends Controller
{
    public function __construct(
        private readonly ReferenceOptionService $service,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $category = $request->query('category_code');
        $search = $request->query('search');
        $onlyActive = $request->boolean('only_active', false);
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));

        $options = $this->service->paginate(
            categoryCode: is_string($category) && $category !== '' ? strtoupper($category) : null,
            onlyActive: $onlyActive,
            perPage: $perPage,
            search: is_string($search) ? $search : null,
        );

        return ReferenceOptionResource::collection($options);
    }

    public function store(StoreReferenceOptionRequest $request): JsonResponse
    {
        /** @var array{category_code: string, code: string, label_bm: string, sort_order?: int, is_active?: bool} $validated */
        $validated = $request->validated();

        $option = $this->service->create(
            data: $validated,
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return (new ReferenceOptionResource($option))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(Request $request, ReferenceOption $referenceOption): ReferenceOptionResource
    {
        /** @var array{category_code?: string, code?: string, label_bm?: string, sort_order?: int, is_active?: bool} $validated */
        $validated = $request->validate([
            'category_code' => ['sometimes', 'string', 'max:60'],
            'code' => ['sometimes', 'string', 'max:60'],
            'label_bm' => ['sometimes', 'string', 'max:150'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $updated = $this->service->update(
            option: $referenceOption,
            data: $validated,
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return new ReferenceOptionResource($updated);
    }

    public function destroy(Request $request, ReferenceOption $referenceOption): Response
    {
        $this->service->delete(
            option: $referenceOption,
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->noContent();
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (int) $id : null;
    }
}
