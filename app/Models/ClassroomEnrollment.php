<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassroomEnrollment extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'year_name',
        'classroom_id',
        'student_member_id',
        'status',
        'joined_on',
        'left_on',
        'note',
        'moved_by',
    ];

    protected $casts = [
        'joined_on' => 'date',
        'left_on' => 'date',
    ];

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'student_member_id');
    }
}
