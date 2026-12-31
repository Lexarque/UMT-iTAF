<?php

declare(strict_types=1);

use App\Domains\DashboardInsight\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// UC-07 (FR-DB-01, FR-AI-01, NFR-08): Role dashboards, risk alerts, AI executive insights.
// Prototype toggle allows local FE integration before Sanctum login is wired; production requires auth:sanctum.
$middleware = config('itaf.prototype_open_dashboard')
    ? []
    : ['auth:sanctum', 'user.active'];

Route::prefix('dashboard')
    ->middleware($middleware)
    ->group(function (): void {
        // 0 AI tokens: reads aggregated DB KPIs + latest saved executive_insights row only.
        Route::get('/', [DashboardController::class, 'index']);

        // Token-guarded AI generation: rate limited per user/IP + daily global cap + metrics-hash cache.
        Route::post('/insights/generate', [DashboardController::class, 'generateInsight'])
            ->middleware('throttle:ai-insight');
    });
