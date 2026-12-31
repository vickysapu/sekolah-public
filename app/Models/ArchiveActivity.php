<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Riwayat aktivitas satu arsip (audit trail tingkat arsip). */
class ArchiveActivity extends Model
{
    use BelongsToSchool;

    public $timestamps = false;

    public const ACTIONS = [
        'created' => 'Diarsipkan',
        'updated' => 'Snapshot diperbarui',
        'restoring' => 'Restore diminta',
        'restored' => 'Dikembalikan',
        'restore_denied' => 'Restore ditolak',
        'workflow_requested' => 'Menunggu persetujuan (Fase 3+)',
        'purged' => 'Dihapus permanen',
    ];

    protected $fillable = ['archive_id', 'action', 'description', 'meta', 'user_id', 'created_at'];

    protected $casts = ['meta' => 'array', 'created_at' => 'datetime'];

    public function archive(): BelongsTo
    {
        return $this->belongsTo(Archive::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}
