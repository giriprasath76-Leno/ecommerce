<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationOutbox extends Model
{
    protected $table = 'notifications_outbox';

    protected $fillable = [
        'event_key',
        'channel',
        'template',
        'recipient_masked',
        'recipient_encrypted',
        'order_id',
        'support_ticket_id',
        'payload',
        'status',
        'attempts',
        'max_attempts',
        'last_error',
        'next_retry_at',
        'sent_at',
    ];

    protected $hidden = ['recipient_encrypted'];

    protected function casts(): array
    {
        return [
            'recipient_encrypted' => 'encrypted',
            'payload' => 'array',
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'next_retry_at' => 'immutable_datetime',
            'sent_at' => 'immutable_datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function supportTicket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class);
    }
}
