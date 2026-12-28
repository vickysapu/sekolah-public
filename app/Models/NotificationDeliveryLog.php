<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class NotificationDeliveryLog extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_notification_id', 'channel', 'status', 'error_message', 'attempts'];
}
