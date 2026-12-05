<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VariantPriceRule extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'variant_id', 'pricing_policy_id', 'published_by', 'mode', 'fixed_price', 'stone_charge', 'other_charge',
        'making_fixed', 'making_per_gram', 'making_percent', 'wastage_fixed', 'wastage_percent', 'wastage_weight_grams', 'effective_at',
    ];

    protected function casts(): array
    {
        return [
            'fixed_price' => 'decimal:2', 'stone_charge' => 'decimal:2', 'other_charge' => 'decimal:2',
            'making_fixed' => 'decimal:2', 'making_per_gram' => 'decimal:2', 'making_percent' => 'decimal:4',
            'wastage_fixed' => 'decimal:2', 'wastage_percent' => 'decimal:4', 'wastage_weight_grams' => 'decimal:4',
            'effective_at' => 'immutable_datetime',
        ];
    }

    public function policy(): BelongsTo
    {
        return $this->belongsTo(PricingPolicy::class, 'pricing_policy_id');
    }
}
