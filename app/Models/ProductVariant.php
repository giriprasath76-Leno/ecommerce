<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ProductVariant extends Model
{
    protected $fillable = [
        'product_id', 'metal_grade_id', 'sku', 'label', 'size', 'gross_weight', 'net_weight',
        'stock_mode', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'gross_weight' => 'decimal:4', 'net_weight' => 'decimal:4'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function metalGrade(): BelongsTo
    {
        return $this->belongsTo(MetalGrade::class);
    }

    public function inventoryBalance(): HasOne
    {
        return $this->hasOne(InventoryBalance::class, 'variant_id');
    }
}
