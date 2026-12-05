<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductGemstone extends Model
{
    protected $fillable = ['product_id', 'variant_id', 'gemstone_id', 'quantity', 'cut', 'colour', 'clarity', 'weight_carat'];

    protected function casts(): array
    {
        return ['weight_carat' => 'decimal:4'];
    }

    public function gemstone(): BelongsTo
    {
        return $this->belongsTo(Gemstone::class);
    }
}
