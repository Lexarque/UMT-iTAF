<?php

declare(strict_types=1);

use App\Domains\AdminSupport\Controllers\GovernanceAdminController;
use App\Domains\AdminSupport\Controllers\RbacAdminController;
use App\Domains\AdminSupport\Controllers\ReferenceOptionController;
use Illuminate\Support\Facades\Route;

// UC-01 & UC-09 (FR-AD-01–03, FR-SUP-01, NFR-07):
// Unified RBAC matrix, extra per-user grants, reference data, PIC contacts, API clients, and read-only audit logs.
$middleware = config('itaf.prototype_open_admin')
    ? []
    : ['auth:sanctum', 'user.active'];

Route::prefix('admin')
    ->middleware($middleware)
    ->group(function (): void {
        // Lookup options (units & staff) for dropdowns
        Route::get('/options', [GovernanceAdminController::class, 'options']);

        // Dynamic Reference Data (paginated)
        Route::get('/reference-options', [ReferenceOptionController::class, 'index'])
            ->name('api.v1.admin.reference-options.index');
        Route::post('/reference-options', [ReferenceOptionController::class, 'store'])
            ->name('api.v1.admin.reference-options.store');
        Route::put('/reference-options/{referenceOption}', [ReferenceOptionController::class, 'update'])
            ->name('api.v1.admin.reference-options.update');
        Route::delete('/reference-options/{referenceOption}', [ReferenceOptionController::class, 'destroy'])
            ->name('api.v1.admin.reference-options.destroy');

        // Unified RBAC Matrix
        Route::get('/rbac/matrix', [RbacAdminController::class, 'matrix']);
        Route::put('/rbac/roles/{role}/permissions', [RbacAdminController::class, 'updateRolePermissions']);

        // Users, role assignments & extra per-user permission grants
        Route::get('/users', [RbacAdminController::class, 'users']);
        Route::patch('/users/{user}/status', [RbacAdminController::class, 'updateUserStatus']);
        Route::post('/users/{user}/roles', [RbacAdminController::class, 'assignRole']);
        Route::delete('/role-assignments/{assignment}', [RbacAdminController::class, 'removeRoleAssignment']);
        Route::post('/users/{user}/extra-permissions', [RbacAdminController::class, 'grantExtraPermission']);
        Route::delete('/extra-permissions/{grant}', [RbacAdminController::class, 'revokeExtraPermission']);

        // Unit PIC & appointment letter signatories
        Route::get('/pic-contacts', [GovernanceAdminController::class, 'picContacts']);
        Route::post('/pic-contacts', [GovernanceAdminController::class, 'savePicContact']);

        // Scoped expiring API clients (PED)
        Route::get('/api-clients', [GovernanceAdminController::class, 'apiClients']);
        Route::post('/api-clients', [GovernanceAdminController::class, 'storeApiClient']);
        Route::post('/api-clients/{client}/rotate', [GovernanceAdminController::class, 'rotateApiClient']);
        Route::patch('/api-clients/{client}/status', [GovernanceAdminController::class, 'updateApiClientStatus']);

        // Strictly read-only append-only audit logs (NFR-07)
        Route::get('/audit-logs', [GovernanceAdminController::class, 'auditLogs']);
    });
