<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/** Data master vendor per sekolah. */
class Vendor extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['aktif', 'nonaktif'];

    protected $fillable = [
        'code', 'name', 'npwp', 'category', 'contact_person',
        'email', 'phone', 'address', 'bank_account', 'status', 'data',
    ];

    protected $casts = ['data' => 'array'];
}
