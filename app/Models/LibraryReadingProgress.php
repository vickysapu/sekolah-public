<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LibraryReadingProgress extends Model
{
    use BelongsToSchool;

    protected $table = 'library_reading_progress';

    protected $fillable = ['library_book_id', 'member_id', 'current_page', 'total_pages', 'percent', 'last_read_at'];

    protected $casts = [
        'current_page' => 'integer',
        'total_pages' => 'integer',
        'percent' => 'integer',
        'last_read_at' => 'datetime',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(LibraryBook::class, 'library_book_id');
    }
}
