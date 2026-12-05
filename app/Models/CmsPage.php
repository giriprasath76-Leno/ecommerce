<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsPage extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'published_version_id',
    ];

    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(CmsVersion::class, 'published_version_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(CmsVersion::class)->orderByDesc('version_number');
    }

    public function publications(): HasMany
    {
        return $this->hasMany(CmsPublication::class)->latest('id');
    }
}
