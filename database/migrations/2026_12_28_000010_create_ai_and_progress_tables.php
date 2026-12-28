<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_assistant_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('member_id')->constrained('school_members')->cascadeOnDelete();
            $table->text('prompt_sanitized');
            $table->json('retrieved_sources');
            $table->text('response_text');
            $table->string('provider_status', 30)->default('local_retrieval_only');
            $table->boolean('helpful')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'member_id']);
        });

        Schema::create('student_learning_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_member_id')->constrained('school_members')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->string('goal_title', 200);
            $table->date('target_date')->nullable();
            $table->string('status', 20)->default('active'); // active, completed
            $table->text('reflection')->nullable();
            $table->foreignId('teacher_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('teacher_note', 500)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'student_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_learning_plans');
        Schema::dropIfExists('ai_assistant_logs');
    }
};
