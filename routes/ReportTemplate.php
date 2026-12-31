<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReportTemplate extends Model
{
    protected $fillable = ['school_id', 'name', 'image_path', 'width', 'height', 'fields'];
    protected $casts = ['fields' => 'array'];
}
