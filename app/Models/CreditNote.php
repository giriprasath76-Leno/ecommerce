<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNote extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $fillable = [
        'credit_note_number',
        'invoice_id',
        'refund_id',
        'trigger_key',
        'amount',
        'currency',
        'reason',
        'snapshot',
        'issued_by',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'issued_at' => 'immutable_datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }
}
