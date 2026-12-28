<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentLearningPlan extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'student_member_id',
        'subject_id',
        'goal_title',
        'target_date',
        'status',
        'reflection',
        'teacher_reviewed_by',
        'teacher_note',
    ];

    protected $casts = ['target_date' => 'date'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
