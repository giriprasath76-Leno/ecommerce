<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PriceQuote extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'reference', 'variant_id', 'variant_price_rule_id', 'metal_rate_id', 'making_charge_version_id', 'supersedes_id',
        'quantity', 'snapshot', 'issued_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'snapshot' => 'array', 'issued_at' => 'immutable_datetime', 'expires_at' => 'immutable_datetime'];
    }
}
