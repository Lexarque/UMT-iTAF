<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// UC-03 (FR-CO-01–04): Course offerings, component-level lecturer assignments, approvals
Route::prefix('course-offerings')
    ->middleware(['auth:sanctum', 'user.active'])
    ->group(function (): void {
        // Domain endpoints added during implementation phase
    });
