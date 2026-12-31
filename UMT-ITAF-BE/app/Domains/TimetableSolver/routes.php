<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// UC-04 (FR-TT-01–02): Constraints, queued Sun–Thu timetable generation, schedule views & stats
Route::prefix('timetables')
    ->middleware(['auth:sanctum', 'user.active'])
    ->group(function (): void {
        // Domain endpoints added during implementation phase
    });
