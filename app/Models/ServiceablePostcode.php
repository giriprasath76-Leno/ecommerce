<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceablePostcode extends Model
{
    protected $fillable = [
        'postcode',
        'city',
        'state',
        'standard_fee',
        'insured_fee',
        'estimated_days_min',
        'estimated_days_max',
        'max_insured_value',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'estimated_days_min' => 'integer',
            'estimated_days_max' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
