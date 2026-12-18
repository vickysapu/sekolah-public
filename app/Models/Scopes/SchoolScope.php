<?php

namespace App\Models\Scopes;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $schoolId = Tenant::id();

        if ($schoolId === null) {
            $builder->whereRaw('1 = 0'); // fail-closed: tanpa konteks sekolah, tidak ada data
            return;
        }

        $builder->where($model->qualifyColumn('school_id'), $schoolId);
    }
}