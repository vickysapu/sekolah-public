<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    use HasFactory;

    public const STATUSES = [
        'draft', 'submitted', 'under_review', 'revision_required',
        'approved', 'rejected', 'active', 'suspended',
    ];

    protected $fillable = ['name', 'code', 'npsn', 'level', 'profile', 'documents', 'settings'];

    protected $casts = [
        'profile' => 'array',
        'documents' => 'array',
        'settings' => 'array'
    ];

    public function members(): HasMany
    {
        return $this->hasMany(SchoolMember::class);
    }
}