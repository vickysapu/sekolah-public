<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KbArticle extends Model
{
    public const VISIBILITIES = ['public', 'school', 'internal'];

    protected $fillable = ['school_id', 'visibility', 'category', 'title', 'body', 'is_published', 'created_by'];

    protected $casts = ['is_published' => 'boolean'];
}
