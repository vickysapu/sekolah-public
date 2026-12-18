<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schools', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->string('npsn', 20)->nullable()->unique();
            $table->string('level', 20)->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->json('profile')->nullable();    // alamat, kontak, penanggung jawab, jumlah guru/murid
            $table->json('documents')->nullable();  // daftar dokumen pendukung
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
