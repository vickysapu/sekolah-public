<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class NotificationPreference extends Model
{
    use BelongsToSchool;

    protected $fillable = ['user_id', 'category', 'in_app_enabled', 'email_enabled'];

    protected $casts = [
        'in_app_enabled' => 'boolean',
        'email_enabled' => 'boolean',
    ];
}
