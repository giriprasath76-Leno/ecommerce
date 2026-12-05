<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PricingPolicy extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $fillable = [
        'code', 'version', 'currency', 'tax_treatment', 'tax_percent', 'discount_percent',
        'max_rate_age_seconds', 'quote_ttl_seconds', 'allow_pure_rate_fallback', 'is_synthetic',
    ];

    protected function casts(): array
    {
        return [
            'tax_percent' => 'decimal:4',
            'discount_percent' => 'decimal:4',
            'max_rate_age_seconds' => 'integer',
            'quote_ttl_seconds' => 'integer',
            'allow_pure_rate_fallback' => 'boolean',
            'is_synthetic' => 'boolean',
        ];
    }
}
