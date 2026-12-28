<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolNotification extends Model
{
    use BelongsToSchool;

    public const CATEGORIES = ['announcement', 'academic', 'assignment', 'exam', 'system'];

    protected $fillable = [
        'user_id',
        'category',
        'priority',
        'title',
        'body',
        'dedup_key',
        'read_at',
    ];

    protected $casts = ['read_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
