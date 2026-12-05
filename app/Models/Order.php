<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'order_number',
        'user_id',
        'checkout_quote_id',
        'stock_reservation_id',
        'reservation_reference',
        'customer_email',
        'customer_phone',
        'status',
        'payment_status',
        'shipment_status',
        'currency',
        'shipping_method',
        'coupon_code',
        'subtotal',
        'discount_total',
        'shipping_total',
        'tax_total',
        'payable_total',
        'shipping_address',
        'billing_address',
        'pricing_snapshot',
        'idempotency_key_hash',
        'request_digest',
        'confirmed_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address' => 'array',
            'billing_address' => 'array',
            'pricing_snapshot' => 'array',
            'confirmed_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function checkoutQuote(): BelongsTo
    {
        return $this->belongsTo(CheckoutQuote::class);
    }

    public function stockReservation(): BelongsTo
    {
        return $this->belongsTo(StockReservation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function guestAccesses(): HasMany
    {
        return $this->hasMany(GuestOrderAccess::class);
    }

    public function paymentAttempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class)->latest('id');
    }

    public function capture(): HasOne
    {
        return $this->hasOne(OrderCapture::class);
    }

    public function paymentExceptions(): HasMany
    {
        return $this->hasMany(PaymentException::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('id');
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class)->latest('id');
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class)->latest('id');
    }
}
