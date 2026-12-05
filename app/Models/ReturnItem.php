<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnItem extends Model
{
    protected $fillable = [
        'return_request_id',
        'order_item_id',
        'inventory_piece_id',
        'quantity',
        'inspection_status',
        'inspection_notes',
        'inspected_by',
        'inspected_at',
        'disposition_event_key',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'inspected_at' => 'immutable_datetime',
        ];
    }

    public function returnRequest(): BelongsTo
    {
        return $this->belongsTo(ReturnRequest::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function piece(): BelongsTo
    {
        return $this->belongsTo(InventoryPiece::class, 'inventory_piece_id');
    }
}
