<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Arsip terpusat: snapshot data + referensi aman ke sumber.
 * Status arsip: archived (masih di lemari), restored (sudah dikembalikan), purged (dihapus permanen).
 */
class Archive extends Model
{
    use BelongsToSchool;

    public const STATUSES = ['archived', 'restored', 'purged'];

    /** Modul sumber yang dapat diarsipkan (Fase 2). */
    public const MODULES = [
        'student' => 'Siswa',
        'teacher' => 'Guru',
        'employee' => 'Karyawan',
        'parent' => 'Orang tua',
        'vendor' => 'Vendor',
        'position' => 'Jabatan',
    ];

    protected $fillable = [
        'category_id', 'module', 'source_id', 'source_key', 'title',
        'snapshot', 'reason', 'status',
        'archived_by', 'archived_at', 'restored_by', 'restored_at', 'purged_by', 'purged_at',
    ];

    protected $attributes = ['status' => 'archived'];

    protected $casts = [
        'snapshot' => 'array',
        'archived_at' => 'datetime',
        'restored_at' => 'datetime',
        'purged_at' => 'datetime',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ArchiveCategory::class, 'category_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(ArchiveActivity::class)->latest('id');
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function restoredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by');
    }

    public function purgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'purged_by');
    }

    /** Periode pengarsipan (pengelompokan bulanan untuk listing & filter). */
    public function periodKey(): string
    {
        return $this->archived_at?->format('Y-m') ?? $this->created_at->format('Y-m');
    }

    public function scopeStillArchived(Builder $q): Builder
    {
        return $q->where('status', 'archived');
    }

    public function moduleLabel(): string
    {
        return self::MODULES[$this->module] ?? $this->module;
    }
}
