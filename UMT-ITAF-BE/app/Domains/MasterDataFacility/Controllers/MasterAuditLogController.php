<?php

declare(strict_types=1);

namespace App\Domains\MasterDataFacility\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Exposes read-only audit log entries for Master Data detail rails (NFR-07).
 */
final class MasterAuditLogController extends Controller
{
    /** @var array<string, string> */
    private const ENTITY_MAP = [
        'academic_units' => 'unit',
        'staff_profiles' => 'staff',
        'academic_sessions' => 'session',
        'programmes' => 'programme',
        'courses' => 'course',
        'buildings' => 'building',
        'rooms' => 'room',
    ];

    public function index(?Request $request = null): JsonResponse
    {
        $perPage = $request !== null
            ? max(1, min((int) $request->query('per_page', 20), 100))
            : 20;

        $paginator = DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->whereIn('audit_logs.entity_type', array_keys(self::ENTITY_MAP))
            ->orderByDesc('audit_logs.id')
            ->paginate($perPage, [
                'audit_logs.id',
                'audit_logs.entity_type',
                'audit_logs.entity_id',
                'audit_logs.action',
                'audit_logs.created_at',
                'users.name as actor_name',
            ]);

        $data = $paginator->getCollection()->map(static function (object $row): array {
            $entityKey = self::ENTITY_MAP[(string) $row->entity_type] ?? 'unit';
            $action = strtoupper((string) $row->action);

            return [
                'id' => (int) $row->id,
                'entity_type' => $entityKey,
                'entity_id' => (int) $row->entity_id,
                'action' => in_array($action, ['CREATE', 'UPDATE', 'DELETE'], true) ? $action : 'UPDATE',
                'actor_name' => is_string($row->actor_name) && $row->actor_name !== '' ? $row->actor_name : 'Sistem',
                'summary' => sprintf('%s rekod %s #%d', match ($action) {
                    'CREATE' => 'Mendaftar',
                    'DELETE' => 'Memadam lembut',
                    default => 'Mengemas kini',
                }, $entityKey, (int) $row->entity_id),
                'created_at' => substr((string) $row->created_at, 0, 16),
            ];
        })->all();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }
}
