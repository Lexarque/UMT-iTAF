<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// UC-06 (FR-WK-01–02): Course preferences, staff KPIs & workloads, appointment letters
Route::prefix('lecturer')
    ->middleware(['auth:sanctum', 'user.active'])
    ->group(function (): void {
        // Domain endpoints added during implementation phase
    });
