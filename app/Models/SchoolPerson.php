<?php
namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class SchoolPerson extends Model
{
    use BelongsToSchool;

    protected $table = 'school_people';
    protected $fillable = ['type','identifier','name','email','data','member_id'];
    protected $casts = ['data' => 'array'];
}
