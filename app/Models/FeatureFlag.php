<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeatureFlag extends Model
{
    protected $fillable = ['school_id', 'key', 'enabled', 'description', 'updated_by'];

    protected $casts = ['enabled' => 'boolean'];

    public static function isEnabled(string $key, ?int $schoolId = null): bool
    {
        if ($schoolId !== null) {
            $schoolFlag = static::where('school_id', $schoolId)->where('key', $key)->first();
            if ($schoolFlag !== null) {
                return $schoolFlag->enabled;
            }
        }

        $globalFlag = static::whereNull('school_id')->where('key', $key)->first();

        return $globalFlag ? $globalFlag->enabled : false;
    }
}
