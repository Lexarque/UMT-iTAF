<?php

declare(strict_types=1);

use App\Domains\MasterDataFacility\Controllers\AcademicSessionController;
use App\Domains\MasterDataFacility\Controllers\AcademicUnitController;
use App\Domains\MasterDataFacility\Controllers\BuildingController;
use App\Domains\MasterDataFacility\Controllers\CourseController;
use App\Domains\MasterDataFacility\Controllers\MasterAuditLogController;
use App\Domains\MasterDataFacility\Controllers\MasterDataBootstrapController;
use App\Domains\MasterDataFacility\Controllers\ProgrammeController;
use App\Domains\MasterDataFacility\Controllers\RoomController;
use App\Domains\MasterDataFacility\Controllers\StaffProfileController;
use Illuminate\Support\Facades\Route;

// UC-02 (FR-MD-01–03): PTJs, staff profiles, sessions, programmes, courses, accreditation, buildings & rooms.
// Prototype toggle allows local FE integration before Sanctum login is wired; production requires auth:sanctum.
$middleware = config('itaf.prototype_open_master_data')
    ? []
    : ['auth:sanctum', 'user.active'];

Route::prefix('master-data')
    ->middleware($middleware)
    ->group(function (): void {
        Route::get('/bootstrap', MasterDataBootstrapController::class);
        Route::get('/audit-logs', [MasterAuditLogController::class, 'index']);

        Route::get('/units', [AcademicUnitController::class, 'index']);
        Route::post('/units', [AcademicUnitController::class, 'store']);
        Route::put('/units/{unit}', [AcademicUnitController::class, 'update']);
        Route::delete('/units/{unit}', [AcademicUnitController::class, 'destroy']);

        Route::get('/staff', [StaffProfileController::class, 'index']);
        Route::post('/staff', [StaffProfileController::class, 'store']);
        Route::put('/staff/{staff}', [StaffProfileController::class, 'update']);
        Route::delete('/staff/{staff}', [StaffProfileController::class, 'destroy']);

        Route::get('/sessions', [AcademicSessionController::class, 'index']);

        Route::get('/programmes', [ProgrammeController::class, 'index']);
        Route::post('/programmes', [ProgrammeController::class, 'store']);
        Route::put('/programmes/{programme}', [ProgrammeController::class, 'update']);
        Route::delete('/programmes/{programme}', [ProgrammeController::class, 'destroy']);

        Route::get('/courses', [CourseController::class, 'index']);
        Route::post('/courses', [CourseController::class, 'store']);
        Route::put('/courses/{course}', [CourseController::class, 'update']);
        Route::delete('/courses/{course}', [CourseController::class, 'destroy']);

        Route::get('/buildings', [BuildingController::class, 'index']);
        Route::post('/buildings', [BuildingController::class, 'store']);
        Route::put('/buildings/{building}', [BuildingController::class, 'update']);
        Route::delete('/buildings/{building}', [BuildingController::class, 'destroy']);

        Route::get('/rooms', [RoomController::class, 'index']);
        Route::post('/rooms', [RoomController::class, 'store']);
        Route::put('/rooms/{room}', [RoomController::class, 'update']);
        Route::delete('/rooms/{room}', [RoomController::class, 'destroy']);
    });
