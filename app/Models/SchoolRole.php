<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolRole extends Model
{
    use BelongsToSchool;

    /** Tipe dasar menentukan cakupan data; permission menentukan tindakan. */
    public const BASE_TYPES = ['staff', 'teacher', 'student', 'parent'];

    protected $fillable = ['key', 'name', 'base_type', 'permissions', 'is_system'];

    protected $casts = ['permissions' => 'array', 'is_system' => 'boolean'];

    public function members(): HasMany
    {
        return $this->hasMany(SchoolMember::class);
    }
}
