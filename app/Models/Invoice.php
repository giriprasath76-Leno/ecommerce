<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $fillable = [
        'invoice_number',
        'order_id',
        'trigger_event',
        'currency',
        'subtotal',
        'discount_total',
        'shipping_total',
        'tax_total',
        'payable_total',
        'snapshot',
        'pdf_path',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class);
    }
}
