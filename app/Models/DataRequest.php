<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class DataRequest extends Model
{
    use BelongsToSchool;

    public const TYPES = ['access', 'correction', 'export', 'deletion'];

    protected $fillable = ['user_id', 'type', 'detail', 'status', 'response', 'handled_by'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
