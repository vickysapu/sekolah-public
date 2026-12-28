<?php

namespace App\Services\Library;

use App\Models\LibraryBook;
use App\Models\LibraryBookmark;
use App\Models\LibraryReadingProgress;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class LibraryService
{
    public function createBook(array $data, UploadedFile $file, int $userId): LibraryBook
    {
        $path = Storage::disk('local')->putFile('library/'.Tenant::id(), $file);

        $book = LibraryBook::create([
            'title' => $data['title'],
            'author' => $data['author'],
            'category' => $data['category'],
            'tags' => $data['tags'] ?? null,
            'description' => $data['description'] ?? null,
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/pdf',
            'file_size' => $file->getSize(),
            'license_type' => $data['license_type'] ?? 'school_internal',
            'copyright_holder' => $data['copyright_holder'] ?? null,
            'allow_download' => (bool) ($data['allow_download'] ?? false),
            'status' => 'draft',
            'ocr_status' => filled($data['extracted_text'] ?? null) ? 'pending_review' : 'not_available',
            'extracted_text' => $data['extracted_text'] ?? null,
            'uploaded_by' => $userId,
        ]);

        AuditLogger::record('library.book_uploaded', $book, ['title' => $book->title]);

        return $book;
    }

    public function updateBook(LibraryBook $book, array $data): LibraryBook
    {
        return DB::transaction(function () use ($book, $data) {
            $book = LibraryBook::lockForUpdate()->findOrFail($book->id);

            $nextStatus = $data['status'] ?? $book->status;
            $ocrStatus = $data['ocr_status'] ?? $book->ocr_status;

            if ($nextStatus === 'published' && $ocrStatus === 'pending_review') {
                throw ValidationException::withMessages([
                    'status' => 'Teks OCR masih berstatus menunggu peninjauan; verifikasi dulu sebelum mempublikasikan.',
                ]);
            }

            $book->fill([
                'title' => $data['title'] ?? $book->title,
                'author' => $data['author'] ?? $book->author,
                'category' => $data['category'] ?? $book->category,
                'tags' => $data['tags'] ?? $book->tags,
                'description' => $data['description'] ?? $book->description,
                'license_type' => $data['license_type'] ?? $book->license_type,
                'copyright_holder' => $data['copyright_holder'] ?? $book->copyright_holder,
                'allow_download' => array_key_exists('allow_download', $data) ? (bool) $data['allow_download'] : $book->allow_download,
                'status' => $nextStatus,
                'ocr_status' => $ocrStatus,
                'extracted_text' => array_key_exists('extracted_text', $data) ? $data['extracted_text'] : $book->extracted_text,
            ]);
            $book->save();

            AuditLogger::record('library.book_updated', $book, ['status' => $book->status, 'ocr_status' => $book->ocr_status]);

            return $book;
        });
    }

    public function saveBookmark(LibraryBook $book, int $memberId, int $pageNumber, ?string $note): LibraryBookmark
    {
        $bookmark = LibraryBookmark::create([
            'library_book_id' => $book->id,
            'member_id' => $memberId,
            'page_number' => $pageNumber,
            'note' => $note,
        ]);

        return $bookmark;
    }

    public function deleteBookmark(int $bookmarkId, int $memberId): void
    {
        $bookmark = LibraryBookmark::where('member_id', $memberId)->findOrFail($bookmarkId);
        $bookmark->delete();
    }

    public function updateProgress(LibraryBook $book, int $memberId, int $currentPage, int $totalPages): LibraryReadingProgress
    {
        $total = max(1, $totalPages);
        $current = min(max(1, $currentPage), $total);
        $percent = (int) round(($current / $total) * 100);

        return LibraryReadingProgress::updateOrCreate(
            ['library_book_id' => $book->id, 'member_id' => $memberId],
            ['current_page' => $current, 'total_pages' => $total, 'percent' => $percent, 'last_read_at' => now()]
        );
    }
}
