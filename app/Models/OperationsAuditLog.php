<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationsAuditLog extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $fillable = [
        'actor_id',
        'action',
        'resource_type',
        'resource_id',
        'before',
        'after',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
