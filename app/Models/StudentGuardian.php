<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGuardian extends Model
{
    use BelongsToSchool; // school_id dipaksa dari konteks sekolah, dan semua query difilter

    public const RELATIONS = ['ayah', 'ibu', 'wali'];

    protected $fillable = ['student_member_id', 'parent_member_id', 'relation'];

    protected $casts = ['verified_at' => 'datetime'];

    public function studentMember(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'student_member_id');
    }

    public function parentMember(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'parent_member_id');
    }
}