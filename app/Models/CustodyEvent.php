<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustodyEvent extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $fillable = [
        'shipment_id',
        'inventory_piece_id',
        'actor_id',
        'event_type',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function piece(): BelongsTo
    {
        return $this->belongsTo(InventoryPiece::class, 'inventory_piece_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
