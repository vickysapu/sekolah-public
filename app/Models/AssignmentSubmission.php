<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentSubmission extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'assignment_id',
        'student_member_id',
        'answer_text',
        'file_path',
        'file_name',
        'file_mime',
        'revision_number',
        'status',
        'is_late',
        'submitted_at',
        'score',
        'feedback',
        'graded_by',
        'graded_at',
    ];

    protected $casts = [
        'is_late' => 'boolean',
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'score' => 'float',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'student_member_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(AssignmentSubmissionRevision::class, 'submission_id');
    }
}
