<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Metal extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name'];

    public function grades(): HasMany
    {
        return $this->hasMany(MetalGrade::class);
    }
}
