<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentGrade extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'grade_component_id',
        'student_member_id',
        'score',
        'note',
        'is_published',
        'graded_by',
    ];

    protected $casts = [
        'score' => 'float',
        'is_published' => 'boolean',
    ];

    public function component(): BelongsTo
    {
        return $this->belongsTo(GradeComponent::class, 'grade_component_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'student_member_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(GradeCorrectionLog::class);
    }
}
