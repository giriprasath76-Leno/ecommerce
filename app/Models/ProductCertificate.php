<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductCertificate extends Model
{
    protected $fillable = ['product_id', 'variant_id', 'type', 'label', 'reference', 'issuer', 'document_path', 'public_information'];

    protected $hidden = ['document_path'];

    protected function casts(): array
    {
        return ['public_information' => 'boolean'];
    }
}
