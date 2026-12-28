<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AcademicEvent extends Model
{
    use BelongsToSchool;

    public const TYPES = ['holiday', 'exam', 'activity', 'academic'];

    protected $fillable = ['year_name', 'title', 'type', 'starts_on', 'ends_on', 'description', 'created_by'];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
    ];
}
