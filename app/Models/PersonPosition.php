<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Penugasan jabatan ke data master (person) atau akun (member). Satu orang boleh >1 jabatan. */
class PersonPosition extends Model
{
    use BelongsToSchool;

    protected $fillable = ['position_id', 'person_id', 'member_id', 'year_name', 'starts_on', 'ends_on'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(SchoolPerson::class, 'person_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(SchoolMember::class, 'member_id');
    }
}
