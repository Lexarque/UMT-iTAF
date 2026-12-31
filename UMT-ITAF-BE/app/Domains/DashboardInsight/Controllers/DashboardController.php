<?php

declare(strict_types=1);

namespace App\Domains\DashboardInsight\Controllers;

use App\Domains\DashboardInsight\Requests\DashboardQueryRequest;
use App\Domains\DashboardInsight\Requests\GenerateInsightRequest;
use App\Domains\DashboardInsight\Services\DashboardService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Thin HTTP controller delegating all dashboard logic to the unified DashboardService facade.
 * Note: GET /dashboard never triggers external AI calls (0 tokens on page load).
 */
final class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
    ) {}

    public function index(DashboardQueryRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $viewModel = $this->dashboardService->viewModel(
            sessionId: isset($validated['session_id']) ? (int) $validated['session_id'] : null,
            unitId: isset($validated['unit_id']) ? (int) $validated['unit_id'] : null,
            roleScope: (string) ($validated['role_scope'] ?? 'DEAN'),
        );

        return response()->json(['data' => $viewModel]);
    }

    public function generateInsight(GenerateInsightRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->dashboardService->refreshInsight(
            sessionId: isset($validated['session_id']) ? (int) $validated['session_id'] : null,
            unitId: isset($validated['unit_id']) ? (int) $validated['unit_id'] : null,
            roleScope: (string) ($validated['role_scope'] ?? 'DEAN'),
            actorId: $request->user()?->getAuthIdentifier() !== null
                ? (int) $request->user()->getAuthIdentifier()
                : null,
            ipAddress: $request->ip(),
        );

        return response()->json(['data' => $result], Response::HTTP_OK);
    }
}
