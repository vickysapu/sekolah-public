<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });

        Schema::create('school_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('key', 60);
            $table->string('name', 80);
            $table->string('base_type', 20);
            $table->json('permissions');
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->unique(['school_id', 'key']);
        });

        Schema::table('school_members', function (Blueprint $table) {
            $table->foreignId('school_role_id')->nullable()->after('role')->constrained('school_roles')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('school_members', fn (Blueprint $table) => $table->dropConstrainedForeignId('school_role_id'));
        Schema::dropIfExists('school_roles');
        Schema::dropIfExists('permissions');
    }
};
