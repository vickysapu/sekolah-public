<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->string('title', 200);
            $table->string('author', 150);
            $table->string('category', 80);
            $table->string('tags', 255)->nullable();
            $table->text('description')->nullable();
            $table->string('file_path', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('license_type', 80)->default('school_internal');
            $table->string('copyright_holder', 150)->nullable();
            $table->boolean('allow_download')->default(false);
            $table->string('status', 20)->default('draft'); // draft, published, archived
            $table->string('ocr_status', 30)->default('not_available'); // not_available, pending_review, verified
            $table->longText('extracted_text')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'status', 'category']);
        });

        Schema::create('library_bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('library_book_id')->constrained('library_books')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('school_members')->cascadeOnDelete();
            $table->unsignedInteger('page_number')->default(1);
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['library_book_id', 'member_id']);
        });

        Schema::create('library_reading_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('library_book_id')->constrained('library_books')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('school_members')->cascadeOnDelete();
            $table->unsignedInteger('current_page')->default(1);
            $table->unsignedInteger('total_pages')->default(1);
            $table->unsignedTinyInteger('percent')->default(0);
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['library_book_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_reading_progress');
        Schema::dropIfExists('library_bookmarks');
        Schema::dropIfExists('library_books');
    }
};
