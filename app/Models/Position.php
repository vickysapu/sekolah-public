<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Jabatan struktural/fungsional — dinamis per sekolah, bukan role akun dan bukan permission. */
class Position extends Model
{
    use BelongsToSchool;

    public const CATEGORIES = ['struktural', 'fungsional', 'tenaga_kependidikan'];

    protected $fillable = ['name', 'category', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function assignments(): HasMany
    {
        return $this->hasMany(PersonPosition::class);
    }
}
