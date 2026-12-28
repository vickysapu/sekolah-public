<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class GradeAppeal extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_grade_id', 'student_member_id', 'reason', 'status', 'score_before', 'score_after', 'decision_note', 'decided_by', 'decided_at'];

    protected $casts = ['score_before' => 'float', 'score_after' => 'float', 'decided_at' => 'datetime'];

    public function grade()
    {
        return $this->belongsTo(StudentGrade::class, 'student_grade_id');
    }

    public function student()
    {
        return $this->belongsTo(SchoolMember::class, 'student_member_id');
    }
}
