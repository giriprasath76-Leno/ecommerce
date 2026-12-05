<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderCapture extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'payment_attempt_id',
        'payment_event_id',
        'captured_amount',
        'currency',
        'captured_at',
    ];

    protected function casts(): array
    {
        return [
            'captured_at' => 'immutable_datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function paymentAttempt(): BelongsTo
    {
        return $this->belongsTo(PaymentAttempt::class);
    }

    public function paymentEvent(): BelongsTo
    {
        return $this->belongsTo(PaymentEvent::class);
    }
}
