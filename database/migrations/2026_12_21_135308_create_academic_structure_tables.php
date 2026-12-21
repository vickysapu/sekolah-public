<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('year_name', 9);              // 2026/2027
            $table->unsignedTinyInteger('semester');     // 1 atau 2
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('planned'); // planned, active, closed
            $table->timestamps();

            $table->unique(['school_id', 'year_name', 'semester']);
            $table->index(['school_id', 'status']);
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('year_name', 9);
            $table->string('name', 50);
            $table->string('grade', 10);
            $table->timestamps();

            $table->unique(['school_id', 'year_name', 'name']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name', 100);
            $table->timestamps();

            $table->unique(['school_id', 'code']);
        });

        Schema::create('class_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('teacher_member_id')->nullable()->constrained('school_members')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['classroom_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('academic_terms');
    }
};