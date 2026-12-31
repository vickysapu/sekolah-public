<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2 — Sistem Arsip Terpusat (Centralized Archive).
 *
 * Pendekatan: snapshot + referensi sumber yang aman.
 * - Tabel arsip TIDAK menggandakan tabel sumber; ia menyimpan salinan JSON (snapshot)
 *   dari data pada saat pengarsipan, plus referensi (source_type + source_key) untuk restore.
 * - `status` arsip: archived | restored | purged.
 * - Sumber yang diarsipkan ditandai status 'diarsipkan' sehingga tidak muncul lagi
 *   pada daftar aktif modul sumber; restore mengembalikan status sebelumnya.
 */
return new class extends Migration {
    public const CATEGORIES = [
        ['key' => 'siswa', 'label' => 'Arsip Siswa'],
        ['key' => 'guru', 'label' => 'Arsip Guru'],
        ['key' => 'karyawan', 'label' => 'Arsip Karyawan'],
        ['key' => 'orang_tua', 'label' => 'Arsip Orang Tua'],
        ['key' => 'vendor', 'label' => 'Arsip Vendor'],
        ['key' => 'jabatan', 'label' => 'Arsip Jabatan'],
    ];

    public function up(): void
    {
        Schema::create('archive_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->string('key', 50);                    // siswa, guru, ..., atau custom
            $t->string('label', 80);
            $t->boolean('is_system')->default(false); // kategori bawaan tidak bisa dihapus
            $t->timestamps();

            $t->unique(['school_id', 'key']);
        });

        Schema::create('archives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('archive_categories')->nullOnDelete();
            $t->string('module', 30);                 // student|teacher|employee|parent|vendor|position
            $t->unsignedBigInteger('source_id')->nullable(); // referensi aman ke tabel sumber
            $t->string('source_key', 60)->nullable();       // nomor induk / kode (stabil utk import/export)
            $t->string('title', 150);                       // nama entitas saat diarsipkan
            $t->json('snapshot');                           // salinan penuh data + relasi pendukung
            $t->string('reason', 255)->nullable();
            $t->string('status', 20)->default('archived');  // archived, restored, purged
            $t->unsignedBigInteger('archived_by')->nullable();
            $t->timestamp('archived_at');
            $t->unsignedBigInteger('restored_by')->nullable();
            $t->timestamp('restored_at')->nullable();
            $t->unsignedBigInteger('purged_by')->nullable();
            $t->timestamp('purged_at')->nullable();
            $t->timestamps();

            $t->index(['school_id', 'module', 'status'], 'arch_school_module_status_idx');
            $t->index(['school_id', 'archived_at'], 'arch_school_date_idx');
            $t->index(['school_id', 'category_id'], 'arch_school_category_idx');
            $t->unique(['school_id', 'module', 'source_id'], 'arch_source_unique');
        });

        Schema::create('archive_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->foreignId('archive_id')->constrained()->cascadeOnDelete();
            $t->string('action', 40);                  // created|updated|restored|restoring|restore_denied|purged|workflow_requested
            $t->text('description')->nullable();
            $t->json('meta')->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->timestamp('created_at');
        });

        // Kategori sistem per sekolah yang sudah terdaftar.
        $now = now();
        foreach (DB::table('schools')->pluck('id') as $schoolId) {
            foreach (self::CATEGORIES as $c) {
                DB::table('archive_categories')->insertOrIgnore([
                    'school_id' => $schoolId, 'key' => $c['key'], 'label' => $c['label'],
                    'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_activities');
        Schema::dropIfExists('archives');
        Schema::dropIfExists('archive_categories');
    }
};
