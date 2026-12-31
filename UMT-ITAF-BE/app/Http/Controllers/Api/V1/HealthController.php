<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

final class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'unavailable';

        try {
            DB::select('SELECT 1');
            $dbStatus = 'ok';
        } catch (Throwable) {
            $dbStatus = 'unavailable';
        }

        return response()->json([
            'status' => 'ok',
            'service' => 'umt-itaf-api',
            'version' => 'v2.0',
            'database' => $dbStatus,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
