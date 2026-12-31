<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat transisi status siswa — dasar audit trail, non-destruktif. */
class StudentStatusHistory extends Model
{
    use BelongsToSchool;

    protected $fillable = ['person_id', 'from_status', 'to_status', 'reason', 'changed_by', 'changed_at'];

    protected $casts = ['changed_at' => 'datetime'];

    public function person(): BelongsTo
    {
        return $this->belongsTo(SchoolPerson::class, 'person_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
