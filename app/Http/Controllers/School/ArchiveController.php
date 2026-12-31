<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Archive;
use App\Models\ArchiveCategory;
use App\Models\PersonPosition;
use App\Models\Position;
use App\Models\SchoolPerson;
use App\Models\Vendor;
use App\Services\Archives\ArchiveService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Fase 2 — Arsip terpusat.
 * Otorisasi per tindakan lewat middleware `permission` (peta route->permission dari DB);
 * tenant isolation lewat global scope BelongsToSchool + route binding scoped.
 */
class ArchiveController extends Controller
{
    public function __construct(private readonly ArchiveService $archives)
    {
    }

    /** Arsip dalam sekolah aktif saja (global scope); ID sekolah lain -> 404. */
    private function archive(Request $r): Archive
    {
        $archive = $r->route('archive');
        abort_unless($archive instanceof Archive, 404);

        return $archive;
    }

    public function index(Request $r)
    {
        $r->validate(['module' => ['nullable', Rule::in(array_keys(Archive::MODULES))]]);

        $filters = $r->only(['search', 'module', 'category', 'period', 'status', 'sort']);
        $archives = $this->archives->query($filters)->paginate(20)->withQueryString();

        return Inertia::render('School/Archives/Index', [
            'archives' => $archives,
            'filters' => $filters + ['search' => '', 'module' => '', 'category' => '', 'period' => '', 'status' => '', 'sort' => 'newest'],
            'modules' => Archive::MODULES,
            'categories' => ArchiveCategory::orderBy('label')->get(['id', 'key', 'label', 'is_system']),
            'periods' => $this->archives->periods(),
            'counts' => Archive::whereIn('status', ['archived', 'restored'])
                ->selectRaw('module, count(*) as total')->groupBy('module')->pluck('total', 'module'),
        ]);
    }

    public function show(Request $r)
    {
        $archive = $this->archive($r);
        $archive->load(['category:id,key,label', 'activities.user:id,name', 'archivedBy:id,name', 'restoredBy:id,name', 'purgedBy:id,name']);

        return Inertia::render('School/Archives/Show', [
            'archive' => $archive,
            'categories' => ArchiveCategory::orderBy('label')->get(['id', 'key', 'label', 'is_system']),
        ]);
    }

    /** Arsipkan data master dari modul sumber. */
    public function store(Request $r)
    {
        $d = $r->validate([
            'module' => ['required', Rule::in(array_keys(Archive::MODULES))],
            'source_id' => ['required', 'integer'],
            'reason' => ['nullable', 'max:255'],
            'category_id' => ['nullable', 'integer'],
        ]);

        $source = match (true) {
            in_array($d['module'], ['student', 'teacher', 'employee', 'parent'], true)
                => SchoolPerson::where('type', $d['module'])->findOrFail($d['source_id']),
            $d['module'] === 'vendor' => Vendor::findOrFail($d['source_id']),
            default => Position::findOrFail($d['source_id']),
        };

        $archive = $this->archives->archive($source, $d['module'], $d['reason'] ?? null, $d['category_id'] ?? null);

        return redirect()->route('school.archives.show', $archive)->with('status', 'Data berhasil diarsipkan.');
    }

    /** Ubah kategori / alasan arsip. */
    public function update(Request $r, Archive $archive)
    {
        $d = $r->validate([
            'category_id' => ['nullable', Rule::exists('archive_categories', 'id')],
            'reason' => ['nullable', 'max:255'],
        ]);

        $this->archives->updateMeta($archive, $d);

        return back()->with('status', 'Arsip diperbarui.');
    }

    /** Restore dasar (Fase 2). Fase 3/4: request ini dapat dialihkan ke workflow approval. */
    public function restore(Request $r, Archive $archive)
    {
        $d = $r->validate(['reason' => ['nullable', 'max:255']]);

        $this->archives->restore($archive, $d['reason'] ?? null);

        return back()->with('status', 'Data berhasil dikembalikan ke modul sumber.');
    }

    /** Penghapusan permanen — dilindungi permission archives.delete di route. */
    public function destroy(Request $r, Archive $archive)
    {
        $d = $r->validate([
            'confirm_title' => ['required', 'string'],
            'reason' => ['nullable', 'max:255'],
        ]);

        // konfirmasi eksplisit: pengguna harus mengetik judul arsip
        if (trim(strtolower($d['confirm_title'])) !== trim(strtolower($archive->title))) {
            return back()->withErrors(['confirm_title' => 'Konfirmasi tidak cocok. Ketik persis judul arsip untuk menghapus permanen.']);
        }

        $this->archives->purge($archive, $d['reason'] ?? null);

        return redirect()->route('school.archives.index')->with('status', 'Arsip dan data sumber telah dihapus permanen.');
    }

    // ---------- Kategori arsip ----------

    public function categories(Request $r)
    {
        $categories = ArchiveCategory::withCount('archives')->orderBy('label')->get();

        return Inertia::render('School/Archives/Categories', [
            'categories' => $categories,
            'modules' => Archive::MODULES,
        ]);
    }

    public function storeCategory(Request $r)
    {
        $d = $this->validateCategory($r);
        $d['is_system'] = false;

        $category = ArchiveCategory::create($d);

        return back()->with('status', 'Kategori "'.$category->label.'" dibuat.');
    }

    public function updateCategory(Request $r, ArchiveCategory $category)
    {
        abort_unless($category instanceof ArchiveCategory, 404);
        $d = $this->validateCategory($r, $category->id);

        // key kategori sistem tidak diubah agar pemetaan modul tetap
        if ($category->is_system) {
            unset($d['key']);
        }
        $category->fill($d)->save();

        return back()->with('status', 'Kategori diperbarui.');
    }

    public function destroyCategory(Request $r, ArchiveCategory $category)
    {
        abort_unless($category instanceof ArchiveCategory, 404);
        if ($category->is_system) {
            return back()->withErrors(['category' => 'Kategori bawaan tidak dapat dihapus.']);
        }
        if ($category->archives()->exists()) {
            return back()->withErrors(['category' => 'Kategori masih dipakai arsip. Pindahkan arsip terlebih dahulu.']);
        }

        $category->delete();

        return back()->with('status', 'Kategori dihapus.');
    }

    private function validateCategory(Request $r, ?int $ignore = null): array
    {
        return $r->validate([
            'key' => [
                'required', 'max:50', 'regex:/^[a-z0-9_]+$/',
                Rule::unique('archive_categories', 'key')
                    ->where('school_id', \App\Support\Tenant::id())->ignore($ignore),
            ],
            'label' => ['required', 'max:80'],
        ]);
    }

    /**
     * Data master yang BELUM diarsipkan — untuk modal "Arsipkan" pada listing arsip.
     * Daftar aktif modul sumber secara alami sudah excludes status 'diarsipkan'.
     */
    public function candidates(Request $r)
    {
        $d = $r->validate(['module' => ['required', Rule::in(array_keys(Archive::MODULES))]]);
        $q = match (true) {
            $d['module'] === 'vendor' => Vendor::where('status', '!=', ArchiveService::ARCHIVED_STATUS)
                ->get(['id', 'code as identifier', 'name', 'status']),
            $d['module'] === 'position' => Position::get(['id', 'name'])->map
                ->setAttribute('identifier', null),
            default => SchoolPerson::where('type', $d['module'])
                ->where('status', '!=', ArchiveService::ARCHIVED_STATUS)
                ->get(['id', 'identifier', 'name', 'status']),
        };

        return response()->json(['candidates' => $q]);
    }
}
