<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| UMT-iTAF v2.0 REST API Routes (English contracts per NFR-01)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function (): void {
    Route::get('/health', HealthController::class)->name('api.v1.health');

    $domainRoutes = [
        'AdminSupport',
        'MasterDataFacility',
        'CourseOffering',
        'TimetableSolver',
        'RoomBooking',
        'LecturerKpiLetter',
        'DashboardInsight',
        'DemandForecast',
        'IntegrationReport',
    ];

    foreach ($domainRoutes as $domain) {
        $routeFile = app_path("Domains/{$domain}/routes.php");
        if (file_exists($routeFile)) {
            require $routeFile;
        }
    }
});
