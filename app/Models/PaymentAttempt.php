<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAttempt extends Model
{
    protected $fillable = [
        'public_id',
        'order_id',
        'provider',
        'provider_order_id',
        'provider_payment_id',
        'expected_amount',
        'captured_amount',
        'currency',
        'status',
        'checkout_url',
        'idempotency_key_hash',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
