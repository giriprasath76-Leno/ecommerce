<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckoutQuote extends Model
{
    protected $fillable = [
        'public_id',
        'cart_id',
        'cart_version',
        'user_id',
        'guest_token_hash',
        'state',
        'currency',
        'postcode',
        'shipping_method',
        'coupon_code',
        'input_fingerprint',
        'subtotal',
        'discount_total',
        'shipping_total',
        'tax_total',
        'payable_total',
        'snapshot',
        'issued_at',
        'expires_at',
        'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'cart_version' => 'integer',
            'snapshot' => 'array',
            'issued_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
        ];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
