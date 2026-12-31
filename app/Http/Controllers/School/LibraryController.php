<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\LibraryBook;
use App\Services\AuditLogger;
use App\Services\Library\LibraryService;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LibraryController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->attributes->get('membership');
        $canManage = Permissions::route($member, 'school.library.store');
        $search = trim((string) $request->query('q', ''));
        $category = trim((string) $request->query('category', ''));

        $query = LibraryBook::query()
            ->when(! $canManage, fn ($q) => $q->where('status', 'published'))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $q->where(fn ($sub) => $sub
                    ->where('title', 'like', $like)
                    ->orWhere('author', 'like', $like)
                    ->orWhere('tags', 'like', $like)
                    ->orWhere('extracted_text', 'like', $like)
                );
            })
            ->with(['progressRecords' => fn ($q) => $q->where('member_id', $member->id)])
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'title' => $b->title,
                'author' => $b->author,
                'category' => $b->category,
                'tags' => $b->tags,
                'status' => $b->status,
                'ocr_status' => $b->ocr_status,
                'allow_download' => $b->allow_download,
                'license_type' => $b->license_type,
                'progress' => $b->progressRecords->first()?->percent ?? 0,
            ]);

        return Inertia::render('School/Library/Index', [
            'books' => $query,
            'canManage' => $canManage,
            'filters' => ['q' => $search, 'category' => $category],
            'ocrEngineAvailable' => false,
        ]);
    }

    public function store(Request $request, LibraryService $service)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'author' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80'],
            'tags' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'license_type' => ['nullable', 'string', 'max:80'],
            'copyright_holder' => ['nullable', 'string', 'max:150'],
            'allow_download' => ['boolean'],
            'extracted_text' => ['nullable', 'string'],
            'file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ]);

        $service->createBook($data, $request->file('file'), $request->user()->id);

        return back()->with('status', 'Buku berhasil diunggah sebagai draft.');
    }

    public function show(int $id, Request $request)
    {
        $member = $request->attributes->get('membership');
        $canManage = Permissions::route($member, 'school.library.store');
        $book = LibraryBook::findOrFail($id);

        abort_if(! $canManage && $book->status !== 'published', 403, 'Buku belum dipublikasikan.');

        $progress = $book->progressRecords()->where('member_id', $member->id)->first();
        $bookmarks = $book->bookmarks()->where('member_id', $member->id)->orderBy('page_number')->get(['id', 'page_number', 'note']);

        return Inertia::render('School/Library/Show', [
            'book' => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'category' => $book->category,
                'tags' => $book->tags,
                'description' => $book->description,
                'license_type' => $book->license_type,
                'copyright_holder' => $book->copyright_holder,
                'allow_download' => $book->allow_download,
                'status' => $book->status,
                'ocr_status' => $book->ocr_status,
                'extracted_text' => $book->extracted_text,
                'file_url' => route('school.library.file', $book->id),
                'download_url' => $book->allow_download ? route('school.library.file', ['id' => $book->id, 'download' => 1]) : null,
            ],
            'progress' => $progress ? [
                'current_page' => $progress->current_page,
                'total_pages' => $progress->total_pages,
                'percent' => $progress->percent,
            ] : ['current_page' => 1, 'total_pages' => 1, 'percent' => 0],
            'bookmarks' => $bookmarks,
            'canManage' => $canManage,
            'ocrEngineAvailable' => false,
        ]);
    }

    public function update(int $id, Request $request, LibraryService $service)
    {
        $book = LibraryBook::findOrFail($id);
        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'author' => ['sometimes', 'string', 'max:150'],
            'category' => ['sometimes', 'string', 'max:80'],
            'tags' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'license_type' => ['nullable', 'string', 'max:80'],
            'copyright_holder' => ['nullable', 'string', 'max:150'],
            'allow_download' => ['boolean'],
            'status' => ['sometimes', Rule::in(LibraryBook::STATUSES)],
            'ocr_status' => ['sometimes', Rule::in(['not_available', 'pending_review', 'verified'])],
            'extracted_text' => ['nullable', 'string'],
        ]);

        $service->updateBook($book, $data);

        return back()->with('status', 'Data buku diperbarui.');
    }

    public function file(int $id, Request $request)
    {
        $member = $request->attributes->get('membership');
        $canManage = Permissions::route($member, 'school.library.store');
        $book = LibraryBook::findOrFail($id);

        abort_if(! $canManage && $book->status !== 'published', 403, 'Buku belum dipublikasikan.');

        $download = $request->boolean('download');
        abort_if($download && ! $book->allow_download && ! $canManage, 403, 'Unduhan dinonaktifkan untuk buku ini.');
        abort_unless(Storage::disk('local')->exists($book->file_path), 404);

        AuditLogger::record($download ? 'library.book_downloaded' : 'library.book_viewed', $book);

        if ($download) {
            return Storage::disk('local')->download($book->file_path, str($book->title)->slug().'.pdf');
        }

        return Storage::disk('local')->response($book->file_path, str($book->title)->slug().'.pdf', [
            'Content-Type' => $book->mime_type,
            'Content-Disposition' => 'inline; filename="'.str($book->title)->slug().'.pdf"',
        ]);
    }

    public function storeBookmark(int $id, Request $request, LibraryService $service)
    {
        $member = $request->attributes->get('membership');
        $book = LibraryBook::findOrFail($id);
        abort_if(! Permissions::route($member, 'school.library.store') && $book->status !== 'published', 403);

        $data = $request->validate([
            'page_number' => ['required', 'integer', 'min:1', 'max:10000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $service->saveBookmark($book, $member->id, $data['page_number'], $data['note'] ?? null);

        return back()->with('status', 'Bookmark disimpan.');
    }

    public function destroyBookmark(int $bookmarkId, Request $request, LibraryService $service)
    {
        $member = $request->attributes->get('membership');
        $service->deleteBookmark($bookmarkId, $member->id);

        return back()->with('status', 'Bookmark dihapus.');
    }

    public function updateProgress(int $id, Request $request, LibraryService $service)
    {
        $member = $request->attributes->get('membership');
        $book = LibraryBook::findOrFail($id);
        abort_if(! Permissions::route($member, 'school.library.store') && $book->status !== 'published', 403);

        $data = $request->validate([
            'current_page' => ['required', 'integer', 'min:1', 'max:10000'],
            'total_pages' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $service->updateProgress($book, $member->id, $data['current_page'], $data['total_pages']);

        return back()->with('status', 'Progres baca diperbarui.');
    }
}
