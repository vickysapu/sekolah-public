<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceRecord extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['present', 'sick', 'permitted', 'absent', 'late'];

    protected $fillable = [
        'academic_term_id',
        'class_subject_id',
        'student_member_id',
        'recorded_on',
        'status',
        'note',
        'recorded_by',
    ];

    protected $casts = ['recorded_on' => 'date'];

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'student_member_id');
    }
}
