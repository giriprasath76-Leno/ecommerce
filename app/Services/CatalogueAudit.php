<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CatalogueAudit
{
    public function record(User $actor, string $resource, int $id, string $action, ?array $before, ?array $after, string $reason): void
    {
        DB::table('catalogue_audit_events')->insert([
            'user_id' => $actor->id,
            'resource' => $resource,
            'resource_id' => $id,
            'action' => $action,
            'before' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}
