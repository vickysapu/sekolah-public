<?php
namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class ClassName extends Model
{
    use BelongsToSchool;

    protected $table = 'class_names';
    protected $fillable = ['name','grade'];
    protected $casts = ['data' => 'array'];
}
