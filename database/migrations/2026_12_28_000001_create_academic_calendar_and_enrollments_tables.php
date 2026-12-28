<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('year_name', 9);
            $table->string('title', 150);
            $table->string('type', 20); // holiday, exam, activity, academic
            $table->date('starts_on');
            $table->date('ends_on');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'year_name', 'starts_on']);
        });

        Schema::create('classroom_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('year_name', 9);
            $table->foreignId('classroom_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_member_id')->constrained('school_members')->restrictOnDelete();
            $table->string('status', 20)->default('active'); // active, transferred, completed
            $table->date('joined_on');
            $table->date('left_on')->nullable();
            $table->string('note', 255)->nullable();
            $table->foreignId('moved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'student_member_id', 'year_name', 'status'], 'ce_student_year_status_idx');
            $table->index(['classroom_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classroom_enrollments');
        Schema::dropIfExists('academic_events');
    }
};
