<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Local 30% Prototype Toggle
    |--------------------------------------------------------------------------
    | Allows Next.js prototype pages to talk to /api/v1/* while Sanctum login
    | is not yet wired in the frontend. Must stay false in production.
    */
    'prototype_open_master_data' => (bool) env('ITAF_PROTOTYPE_OPEN_MASTER_DATA', false),
    'prototype_open_dashboard' => (bool) env('ITAF_PROTOTYPE_OPEN_DASHBOARD', false),
    'prototype_open_admin' => (bool) env('ITAF_PROTOTYPE_OPEN_ADMIN', false),
];
