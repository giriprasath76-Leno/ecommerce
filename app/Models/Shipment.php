<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    protected $fillable = [
        'order_id',
        'direction',
        'carrier',
        'tracking_number',
        'insured_value',
        'high_value_approval_required',
        'status',
        'dispatched_at',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'high_value_approval_required' => 'boolean',
            'dispatched_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function approval(): HasOne
    {
        return $this->hasOne(ShipmentApproval::class);
    }

    public function custodyEvents(): HasMany
    {
        return $this->hasMany(CustodyEvent::class)->orderBy('id');
    }
}
