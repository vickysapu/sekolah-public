<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1 — Manajemen Data Master Sekolah.
 *
 * - school_people: status eksplisit + relasi ke keanggotaan (person <-> member).
 * - person_positions: jabatan struktural dinamis (dipisahkan dari role akun & permission).
 * - student_status_histories: dasar riwayat status siswa (transisi non-destruktif).
 * - vendors: data master vendor per sekolah.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('school_people', function (Blueprint $t) {
            $t->string('status', 20)->default('aktif')->after('data'); // aktif, nonaktif, lulus, keluar, pindah
            $t->index(['school_id', 'type', 'status'], 'sp_school_type_status_idx');
        });

        Schema::create('positions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->string('name', 80);                                    // Kepala Sekolah, Waka Kurikulum, Bendahara, ...
            $t->string('category', 40)->default('struktural');         // struktural, fungsional, tenaga_kependidikan
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['school_id', 'name']);
        });

        Schema::create('person_positions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->foreignId('position_id')->constrained()->restrictOnDelete();
            // satu orang bisa punya >1 jabatan; boleh melekat ke data master (person) atau akun (member)
            $t->foreignId('person_id')->nullable()->constrained('school_people')->cascadeOnDelete();
            $t->foreignId('member_id')->nullable()->constrained('school_members')->cascadeOnDelete();
            $t->string('year_name', 9)->nullable();                    // periode SK/tugas, opsional
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->timestamps();

            $t->index(['school_id', 'position_id']);
            $t->index(['person_id']);
            $t->index(['member_id']);
        });

        Schema::create('student_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->foreignId('person_id')->constrained('school_people')->cascadeOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->string('reason', 255)->nullable();
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('changed_at');
            $t->timestamps();

            $t->index(['school_id', 'person_id', 'changed_at'], 'ssh_school_person_changed_idx');
        });

        Schema::create('vendors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->string('code', 30);                                    // kode vendor unik per sekolah
            $t->string('name', 120);
            $t->string('npwp', 30)->nullable();
            $t->string('category', 60)->nullable();                    // ATK, Konsumsi, Jasa, ...
            $t->string('contact_person', 80)->nullable();
            $t->string('email', 150)->nullable();
            $t->string('phone', 30)->nullable();
            $t->text('address')->nullable();
            $t->string('bank_account', 60)->nullable();
            $t->string('status', 20)->default('aktif');                // aktif, nonaktif
            $t->json('data')->nullable();                              // kolom kustom bebas
            $t->timestamps();

            $t->unique(['school_id', 'code']);
            $t->index(['school_id', 'status']);
            $t->index(['school_id', 'category']);
        });

        // seed jabatan awal (dapat diubah/dihapus sekolah, tidak dikunci di source code)
        foreach (DB::table('schools')->pluck('id') as $schoolId) {
            $this->seedPositions((int) $schoolId);
        }
    }

    private function seedPositions(int $schoolId): void
    {
        $defaults = [
            ['Kepala Sekolah', 'struktural'],
            ['Wakil Kepala Sekolah', 'struktural'],
            ['Waka Kesiswaan', 'struktural'],
            ['Waka Kurikulum', 'struktural'],
            ['Waka Sarana Prasarana', 'struktural'],
            ['Waka Humas', 'struktural'],
            ['Guru', 'fungsional'],
            ['Wali Kelas', 'fungsional'],
            ['Staf Administrasi', 'tenaga_kependidikan'],
            ['Bendahara', 'tenaga_kependidikan'],
        ];

        $now = now();
        $existing = DB::table('positions')->where('school_id', $schoolId)->pluck('name')->all();
        foreach ($defaults as [$name, $category]) {
            if (in_array($name, $existing, true)) {
                continue;
            }
            DB::table('positions')->insert([
                'school_id' => $schoolId, 'name' => $name, 'category' => $category,
                'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('student_status_histories');
        Schema::dropIfExists('person_positions');
        Schema::dropIfExists('positions');
        Schema::table('school_people', function (Blueprint $t) {
            $t->dropIndex('sp_school_type_status_idx');
            $t->dropColumn('status');
        });
    }
};
