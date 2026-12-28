<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportCard extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'academic_term_id',
        'classroom_id',
        'student_member_id',
        'teacher_note',
        'attendance_summary',
        'subject_grades',
        'final_average',
        'status',
        'published_at',
        'published_by',
    ];

    protected $casts = [
        'attendance_summary' => 'array',
        'subject_grades' => 'array',
        'final_average' => 'float',
        'published_at' => 'datetime',
    ];

    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'student_member_id');
    }
}
