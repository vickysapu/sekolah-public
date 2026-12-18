<?php

namespace App\Models\Concerns;

use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

trait BelongsToSchool
{
    protected static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope());

        static::creating(function ($model) {
            if (Tenant::id() !== null) {
                $model->school_id = Tenant::id(); // selalu dipaksa, tidak bisa diisi dari request
                return;
            }

            if (empty($model->school_id)) {
                throw new RuntimeException('Data sekolah tidak boleh dibuat tanpa konteks sekolah.');
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}