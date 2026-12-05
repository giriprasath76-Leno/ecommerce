<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryBalance extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'variant_id';

    protected $fillable = ['variant_id'];

    protected $attributes = ['available' => 0, 'reserved' => 0, 'sold' => 0, 'quarantined' => 0];

    protected function casts(): array
    {
        return ['available' => 'integer', 'reserved' => 'integer', 'sold' => 'integer', 'quarantined' => 'integer'];
    }
}
