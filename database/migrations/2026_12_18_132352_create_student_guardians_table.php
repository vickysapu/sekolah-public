<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_member_id')->constrained('school_members')->restrictOnDelete();
            $table->foreignId('parent_member_id')->constrained('school_members')->restrictOnDelete();
            $table->string('relation', 20);
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['student_member_id', 'parent_member_id']);
            $table->index(['parent_member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_guardians');
    }
};
