<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MetalGrade extends Model
{
    public $timestamps = false;

    protected $fillable = ['metal_id', 'code', 'label', 'purity_fraction'];

    protected function casts(): array
    {
        return ['purity_fraction' => 'decimal:6'];
    }

    public function metal(): BelongsTo
    {
        return $this->belongsTo(Metal::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(MetalRate::class);
    }
}
