<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// UC-08 (FR-FC-01–02): Enrollment history, programme demand forecasts, draft future schemes
Route::prefix('forecasts')
    ->middleware(['auth:sanctum', 'user.active'])
    ->group(function (): void {
        // Domain endpoints added during implementation phase
    });
