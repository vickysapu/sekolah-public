<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->json('settings')->nullable()->after('documents');
        });

        Schema::table('school_members', function (Blueprint $table) {
            $table->string('nisn', 20)->nullable()->after('nis');
            $table->json('profile')->nullable()->after('status');
            $table->unique(['school_id', 'nisn']);
        });
    }

    public function down(): void
    {
        Schema::table('school_members', function (Blueprint $table) {
            $table->dropUnique(['school_id', 'nisn']);
            $table->dropColumn(['nisn', 'profile']);
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('settings');
        });
    }
};
