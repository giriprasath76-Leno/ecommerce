<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CmsVersion extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $fillable = [
        'cms_page_id',
        'version_number',
        'title',
        'body_html',
        'static_fallback_text',
        'seo_title',
        'seo_description',
        'status',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CmsPage::class, 'cms_page_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
