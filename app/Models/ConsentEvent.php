<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsentEvent extends Model
{
    use RejectsVersionMutation;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'purpose',
        'granted',
        'notice_version',
        'source',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'granted' => 'boolean',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
