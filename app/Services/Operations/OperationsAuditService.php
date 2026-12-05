<?php

namespace App\Services\Operations;

use App\Models\OperationsAuditLog;
use App\Models\User;

class OperationsAuditService
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        ?User $actor,
        string $action,
        string $resourceType,
        int|string $resourceId,
        ?array $before,
        ?array $after,
        string $reason,
    ): OperationsAuditLog {
        return OperationsAuditLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => (string) $resourceId,
            'before' => $before,
            'after' => $after,
            'reason' => trim($reason) !== '' ? mb_substr(trim($reason), 0, 255) : 'Operational update',
            'created_at' => now()->utc(),
        ]);
    }
}
