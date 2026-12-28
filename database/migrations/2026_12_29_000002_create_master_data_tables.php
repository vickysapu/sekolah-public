<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('school_people', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->string('type', 20);              // student, parent, teacher, employee
            $t->string('identifier', 30);        // NIS, NIP, atau nomor induk
            $t->string('name', 100);
            $t->string('email', 150)->nullable();
            $t->json('data')->nullable();        // telepon, kelas, nis_anak, kolom custom
            $t->foreignId('member_id')->nullable()->constrained('school_members')->nullOnDelete();
            $t->timestamps();
            $t->unique(['school_id', 'type', 'identifier']);
        });
        Schema::create('class_names', function (Blueprint $t) {
            $t->id();
            $t->foreignId('school_id')->constrained()->restrictOnDelete();
            $t->string('name', 50);
            $t->string('grade', 10);
            $t->timestamps();
            $t->unique(['school_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_names');
        Schema::dropIfExists('school_people');
    }
};
