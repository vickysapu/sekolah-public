<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kategori arsip (bawaan per modul + custom per sekolah). */
class ArchiveCategory extends Model
{
    use BelongsToSchool;

    protected $fillable = ['key', 'label', 'is_system'];

    protected $casts = ['is_system' => 'boolean'];

    public function archives(): HasMany
    {
        return $this->hasMany(Archive::class, 'category_id');
    }
}
