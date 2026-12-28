<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'exam_id',
        'student_member_id',
        'question_order',
        'started_at',
        'expires_at',
        'submitted_at',
        'status',
        'auto_score',
        'manual_score',
        'total_score',
    ];

    protected $casts = [
        'question_order' => 'array',
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
        'auto_score' => 'float',
        'manual_score' => 'float',
        'total_score' => 'float',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'student_member_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class, 'attempt_id');
    }
}
