<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolMember extends Model
{
    public const ROLES = ['admin', 'staff', 'teacher', 'student', 'parent'];

    protected $fillable = ['user_id', 'role', 'school_role_id', 'nis', 'status', 'nisn', 'profile'];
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

    public function schoolRole(): BelongsTo
    {
        return $this->belongsTo(SchoolRole::class)->withoutGlobalScopes();
    }
}
