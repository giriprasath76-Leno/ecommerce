<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'variant_id', 'inventory_piece_id', 'stock_reservation_line_id', 'actor_id',
        'event_key', 'payload_hash', 'action', 'quantity_delta', 'reason', 'location', 'before', 'after',
    ];

    protected $hidden = ['event_key', 'payload_hash'];

    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'quantity_delta' => 'integer'];
    }
}
