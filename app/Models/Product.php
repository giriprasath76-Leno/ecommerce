<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id', 'code', 'slug', 'title', 'description', 'type', 'occasion', 'status',
        'featured', 'is_synthetic', 'hallmark_reference', 'dimensions', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return ['featured' => 'boolean', 'is_synthetic' => 'boolean'];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', 'active')
            ->when(app()->isProduction(), fn (Builder $product) => $product->where('is_synthetic', false))
            ->whereHas('category', fn (Builder $category) => $category->where('status', 'active'));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(ProductCollection::class, 'product_collection');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('sort_order')->orderBy('id');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(ProductCertificate::class);
    }

    public function stones(): HasMany
    {
        return $this->hasMany(ProductGemstone::class);
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }
}
