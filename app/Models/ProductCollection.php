<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductCollection extends Model
{
    protected $fillable = [
        'slug', 'label', 'description', 'image_path', 'banner_path', 'image_alt',
        'seo_title', 'seo_description', 'status', 'featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['featured' => 'boolean'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_collection');
    }
}
