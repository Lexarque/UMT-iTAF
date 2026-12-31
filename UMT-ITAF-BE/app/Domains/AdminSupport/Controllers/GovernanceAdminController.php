<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Controllers;

use App\Domains\AdminSupport\Services\GovernanceAdminService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class GovernanceAdminController extends Controller
{
    public function __construct(
        private readonly GovernanceAdminService $governanceService,
    ) {}

    public function options(): JsonResponse
    {
        return response()->json(['data' => $this->governanceService->options()]);
    }

    public function picContacts(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', 10), 100));
        $search = $request->query('search');

        return response()->json(
            $this->governanceService->paginatePicContacts($perPage, is_string($search) ? $search : null),
        );
    }

    public function savePicContact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:academic_units,id'],
            'staff_profile_id' => ['nullable', 'integer', 'exists:staff_profiles,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'letter_signatory_name' => ['nullable', 'string', 'max:150'],
            'letter_signatory_position' => ['nullable', 'string', 'max:150'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $id = $this->governanceService->savePicContact(
            data: [
                'unit_id' => (int) $validated['unit_id'],
                'staff_profile_id' => isset($validated['staff_profile_id']) ? (int) $validated['staff_profile_id'] : null,
                'user_id' => isset($validated['user_id']) ? (int) $validated['user_id'] : null,
                'letter_signatory_name' => isset($validated['letter_signatory_name']) ? (string) $validated['letter_signatory_name'] : null,
                'letter_signatory_position' => isset($validated['letter_signatory_position']) ? (string) $validated['letter_signatory_position'] : null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ],
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => ['id' => $id]]);
    }

    public function apiClients(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', 10), 100));

        return response()->json($this->governanceService->paginateApiClients($perPage));
    }

    public function storeApiClient(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_email' => ['required', 'email', 'max:120'],
            'scope_unit_id' => ['nullable', 'integer', 'exists:academic_units,id'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['string', 'max:60'],
            'expires_days' => ['sometimes', 'integer', 'min:7', 'max:365'],
        ]);

        /** @var array<int, string> $scopes */
        $scopes = array_map('strval', $validated['scopes']);

        $created = $this->governanceService->createApiClient(
            data: [
                'name' => (string) $validated['name'],
                'owner_name' => (string) $validated['owner_name'],
                'owner_email' => (string) $validated['owner_email'],
                'scope_unit_id' => isset($validated['scope_unit_id']) ? (int) $validated['scope_unit_id'] : null,
                'scopes' => $scopes,
                'expires_days' => isset($validated['expires_days']) ? (int) $validated['expires_days'] : 90,
            ],
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $created], Response::HTTP_CREATED);
    }

    public function rotateApiClient(Request $request, int $client): JsonResponse
    {
        $validated = $request->validate([
            'overlap_days' => ['sometimes', 'integer', 'min:1', 'max:30'],
        ]);

        $rotated = $this->governanceService->rotateApiClient(
            id: $client,
            overlapDays: isset($validated['overlap_days']) ? (int) $validated['overlap_days'] : 7,
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $rotated]);
    }

    public function updateApiClientStatus(Request $request, int $client): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $this->governanceService->setApiClientActive(
            id: $client,
            isActive: (bool) $validated['is_active'],
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => ['id' => $client, 'is_active' => (bool) $validated['is_active']]]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', 15), 100));
        $action = $request->query('action');
        $entityType = $request->query('entity_type');
        $search = $request->query('search');

        return response()->json(
            $this->governanceService->paginateAuditLogs(
                perPage: $perPage,
                action: is_string($action) ? $action : null,
                entityType: is_string($entityType) ? $entityType : null,
                search: is_string($search) ? $search : null,
            ),
        );
    }

    private function actorId(Request $request): ?int
    {
        $id = $request->user()?->getAuthIdentifier();

        return $id !== null ? (int) $id : null;
    }
}
