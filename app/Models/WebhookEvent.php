<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    use BelongsToSchool;

    protected $fillable = ['provider', 'event_id', 'event_type', 'payload', 'status', 'received_at'];

    protected $casts = [
        'payload' => 'array',
        'received_at' => 'datetime',
    ];
}
