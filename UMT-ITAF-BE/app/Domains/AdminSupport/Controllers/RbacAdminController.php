<?php

declare(strict_types=1);

namespace App\Domains\AdminSupport\Controllers;

use App\Domains\AdminSupport\Services\RbacAdminService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RbacAdminController extends Controller
{
    public function __construct(
        private readonly RbacAdminService $rbacService,
    ) {}

    public function matrix(): JsonResponse
    {
        return response()->json(['data' => $this->rbacService->getMatrix()]);
    }

    public function updateRolePermissions(Request $request, int $role): JsonResponse
    {
        $validated = $request->validate([
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        /** @var array<int, int> $permissionIds */
        $permissionIds = array_map('intval', $validated['permission_ids']);

        $result = $this->rbacService->updateRolePermissions(
            roleId: $role,
            permissionIds: $permissionIds,
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $result]);
    }

    public function users(Request $request): JsonResponse
    {
        $perPage = max(1, min((int) $request->query('per_page', 10), 100));
        $search = $request->query('search');

        return response()->json(
            $this->rbacService->paginateUsers($perPage, is_string($search) ? $search : null),
        );
    }

    public function updateUserStatus(Request $request, int $user): JsonResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updated = $this->rbacService->updateUserStatus(
            userId: $user,
            isActive: (bool) $validated['is_active'],
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $updated]);
    }

    public function assignRole(Request $request, int $user): JsonResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'unit_id' => ['nullable', 'integer', 'exists:academic_units,id'],
        ]);

        $assignment = $this->rbacService->assignRole(
            userId: $user,
            roleId: (int) $validated['role_id'],
            unitId: isset($validated['unit_id']) ? (int) $validated['unit_id'] : null,
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $assignment], Response::HTTP_CREATED);
    }

    public function removeRoleAssignment(Request $request, int $assignment): Response
    {
        $this->rbacService->removeRoleAssignment(
            assignmentId: $assignment,
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->noContent();
    }

    public function grantExtraPermission(Request $request, int $user): JsonResponse
    {
        $validated = $request->validate([
            'permission_id' => ['required', 'integer', 'exists:permissions,id'],
            'unit_id' => ['nullable', 'integer', 'exists:academic_units,id'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $grant = $this->rbacService->grantExtraPermission(
            userId: $user,
            permissionId: (int) $validated['permission_id'],
            unitId: isset($validated['unit_id']) ? (int) $validated['unit_id'] : null,
            expiresAt: isset($validated['expires_at']) ? (string) $validated['expires_at'] : null,
            actorId: $this->actorId($request),
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $grant], Response::HTTP_CREATED);
    }

    public function revokeExtraPermission(Request $request, int $grant): Response
    {
        $this->rbacService->revokeExtraPermission(
            grantId: $grant,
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
