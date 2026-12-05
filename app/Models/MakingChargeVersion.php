<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MakingChargeVersion extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'product_id', 'category_id', 'published_by', 'currency', 'making_fixed', 'making_per_gram', 'making_percent', 'effective_at',
    ];

    protected function casts(): array
    {
        return [
            'making_fixed' => 'decimal:2',
            'making_per_gram' => 'decimal:2',
            'making_percent' => 'decimal:4',
            'effective_at' => 'immutable_datetime',
        ];
    }
}
