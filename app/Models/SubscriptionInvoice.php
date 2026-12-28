<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionInvoice extends Model
{
    protected $fillable = ['school_id', 'subscription_id', 'invoice_number', 'amount_idr', 'status', 'external_ref', 'paid_at'];

    protected $casts = ['paid_at' => 'datetime'];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(SchoolSubscription::class, 'subscription_id');
    }
}
