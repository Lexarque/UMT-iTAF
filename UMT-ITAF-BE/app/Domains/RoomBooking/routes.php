<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// UC-05 (FR-RB-01–02): Standalone room bookings (Tempahan Bilik) and swaps (Penukaran Bilik)
Route::prefix('room-requests')
    ->middleware(['auth:sanctum', 'user.active'])
    ->group(function (): void {
        // Domain endpoints added during implementation phase
    });
