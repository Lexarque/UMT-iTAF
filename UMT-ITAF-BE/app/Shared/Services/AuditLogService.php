<?php

declare(strict_types=1);

namespace App\Shared\Services;

use App\Shared\Enums\AuditAction;
use Illuminate\Support\Facades\DB;

/**
 * Append-only audit log writer (NFR-07).
 * PostgreSQL triggers block UPDATE and DELETE directly at the database level.
 */
final class AuditLogService
{
    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        ?int $userId,
        AuditAction $action,
        string $entityType,
        int $entityId,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ipAddress = null,
    ): void {
        DB::table('audit_logs')->insert([
            'user_id' => $userId,
            'action' => $action->value,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues !== null ? json_encode($oldValues) : null,
            'new_values' => $newValues !== null ? json_encode($newValues) : null,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }
}
