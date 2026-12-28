<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    use BelongsToSchool;

    public const TARGET_ROLES = ['all', 'teacher', 'student', 'parent'];
    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    protected $fillable = [
        'classroom_id',
        'target_role',
        'priority',
        'title',
        'body',
        'published_at',
        'created_by',
    ];

    protected $casts = ['published_at' => 'datetime'];

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }
}
