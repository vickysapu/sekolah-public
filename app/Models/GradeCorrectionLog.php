<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class GradeCorrectionLog extends Model
{
    use BelongsToSchool;

    protected $fillable = ['student_grade_id', 'old_score', 'new_score', 'reason', 'corrected_by'];

    protected $casts = ['old_score' => 'float', 'new_score' => 'float'];
}
