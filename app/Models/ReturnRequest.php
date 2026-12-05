<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReturnRequest extends Model
{
    protected $fillable = [
        'public_id',
        'order_id',
        'user_id',
        'reason',
        'is_defective',
        'is_custom_or_engraved',
        'status',
        'evidence_paths',
        'resolution_notes',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'is_defective' => 'boolean',
            'is_custom_or_engraved' => 'boolean',
            'evidence_paths' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReturnItem::class);
    }
}
