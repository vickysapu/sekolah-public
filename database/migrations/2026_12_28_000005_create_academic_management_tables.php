<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->restrictOnDelete();
            $table->foreignId('class_subject_id')->constrained('class_subjects')->cascadeOnDelete();
            $table->foreignId('student_member_id')->constrained('school_members')->cascadeOnDelete();
            $table->date('recorded_on');
            $table->string('status', 20); // present, sick, permitted, absent, late
            $table->string('note', 255)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['class_subject_id', 'student_member_id', 'recorded_on'], 'att_cs_stu_date_uniq');
            $table->index(['school_id', 'academic_term_id', 'student_member_id'], 'att_term_stu_idx');
        });

        Schema::create('grade_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->restrictOnDelete();
            $table->foreignId('class_subject_id')->constrained('class_subjects')->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedTinyInteger('weight'); // 1..100
            $table->timestamps();

            $table->unique(['academic_term_id', 'class_subject_id', 'name'], 'gc_term_cs_name_uniq');
        });

        Schema::create('student_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_component_id')->constrained('grade_components')->cascadeOnDelete();
            $table->foreignId('student_member_id')->constrained('school_members')->cascadeOnDelete();
            $table->decimal('score', 5, 2);
            $table->string('note', 255)->nullable();
            $table->boolean('is_published')->default(false);
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['grade_component_id', 'student_member_id'], 'sg_comp_stu_uniq');
        });

        Schema::create('grade_correction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('student_grade_id')->constrained('student_grades')->cascadeOnDelete();
            $table->decimal('old_score', 5, 2);
            $table->decimal('new_score', 5, 2);
            $table->string('reason', 500);
            $table->foreignId('corrected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('student_member_id')->constrained('school_members')->cascadeOnDelete();
            $table->text('teacher_note')->nullable();
            $table->json('attendance_summary');
            $table->json('subject_grades');
            $table->decimal('final_average', 5, 2)->default(0);
            $table->string('status', 20)->default('draft'); // draft, published
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_term_id', 'student_member_id'], 'rc_term_stu_uniq');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('grade_correction_logs');
        Schema::dropIfExists('student_grades');
        Schema::dropIfExists('grade_components');
        Schema::dropIfExists('attendance_records');
    }
};
