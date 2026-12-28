<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBook extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['draft', 'published', 'archived'];

    protected $fillable = [
        'title',
        'author',
        'category',
        'tags',
        'description',
        'file_path',
        'mime_type',
        'file_size',
        'license_type',
        'copyright_holder',
        'allow_download',
        'status',
        'ocr_status',
        'extracted_text',
        'uploaded_by',
    ];

    protected $casts = [
        'allow_download' => 'boolean',
        'file_size' => 'integer',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(LibraryBookmark::class);
    }

    public function progressRecords(): HasMany
    {
        return $this->hasMany(LibraryReadingProgress::class);
    }
}
