<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolMember extends Model
{
    public const ROLES = ['admin', 'teacher', 'student', 'parent'];

    protected $fillable = ['user_id', 'role', 'nis', 'status', 'nisn', 'profile'];
    protected $attributes = ['status' => 'active'];
    protected $casts = ['profile' => 'array'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}