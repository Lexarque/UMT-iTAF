<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// UC-09 (FR-RP-01, FR-API-01): Async reports, MyNemo & Central HR inbound/outbound REST APIs
Route::prefix('integrations')
    ->middleware(['auth:sanctum', 'user.active'])
    ->group(function (): void {
        // Domain endpoints added during implementation phase
    });
