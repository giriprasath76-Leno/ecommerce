<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetalRate extends Model
{
    use RejectsVersionMutation;

    public const UPDATED_AT = null;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = ['metal_grade_id', 'published_by', 'currency', 'rate_per_gram', 'effective_at', 'source', 'is_synthetic'];

    protected function casts(): array
    {
        return ['effective_at' => 'immutable_datetime', 'rate_per_gram' => 'decimal:6', 'is_synthetic' => 'boolean'];
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(MetalGrade::class, 'metal_grade_id');
    }
}
