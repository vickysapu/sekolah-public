<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    use BelongsToSchool;

    public const TYPES = ['multiple_choice', 'true_false', 'short_answer', 'essay'];
    public const DIFFICULTIES = ['easy', 'medium', 'hard'];

    protected $fillable = [
        'subject_id',
        'topic',
        'difficulty',
        'type',
        'prompt',
        'options',
        'correct_answer',
        'points',
        'created_by',
    ];

    protected $hidden = ['correct_answer'];

    protected $casts = [
        'options' => 'array',
        'points' => 'float',
    ];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
