<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = ['code', 'name', 'price_idr', 'max_students', 'storage_mb', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
