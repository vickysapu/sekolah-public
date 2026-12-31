<?php
namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolPerson extends Model
{
    use BelongsToSchool;

    public const TYPES = ['student', 'parent', 'teacher', 'employee'];
    public const STATUSES = ['aktif', 'nonaktif', 'lulus', 'keluar', 'pindah'];

    /** Fase 2 — status khusus pada sumber yang sudah masuk arsip terpusat. */
    public const ARCHIVED_STATUS = 'diarsipkan';

    protected $table = 'school_people';
    protected $fillable = ['type', 'identifier', 'name', 'email', 'data', 'member_id', 'status'];
    protected $attributes = ['status' => 'aktif'];
    protected $casts = ['data' => 'array'];

    /** Penugasan jabatan yang melekat langsung pada data master ini. */
    public function positions(): HasMany
    {
        return $this->hasMany(PersonPosition::class, 'person_id');
    }

    /** Riwayat transisi status (terutama siswa). */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(StudentStatusHistory::class, 'person_id');
    }

    /** Relasi orang tua -> anak melalui keanggotaan akun. */
    public function guardianLinks(): HasMany
    {
        return $this->hasMany(StudentGuardian::class, 'parent_member_id', 'member_id');
    }

    public function isStudent(): bool
    {
        return $this->type === 'student';
    }
}
