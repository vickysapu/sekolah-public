<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);                  // access, correction, export, deletion
            $table->text('detail');
            $table->string('status', 20)->default('open'); // open, in_progress, done, rejected
            $table->text('response')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'status']);
        });

        Schema::create('grade_appeals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_grade_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_member_id')->constrained('school_members')->restrictOnDelete();
            $table->text('reason');
            $table->string('status', 20)->default('open'); // open, accepted, rejected
            $table->decimal('score_before', 5, 2);
            $table->decimal('score_after', 5, 2)->nullable();
            $table->text('decision_note')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_appeals');
        Schema::dropIfExists('data_requests');
    }
};
