<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningMaterial extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'class_subject_id',
        'title',
        'topic',
        'content',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'status',
        'publish_at',
        'created_by',
    ];

    protected $casts = [
        'publish_at' => 'datetime',
    ];

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function isVisibleToStudent(): bool
    {
        if ($this->status !== 'published') {
            return false;
        }

        return $this->publish_at === null || $this->publish_at->lte(now());
    }
}
