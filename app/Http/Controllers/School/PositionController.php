<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StorePositionRequest;
use App\Models\PersonPosition;
use App\Models\Position;
use App\Services\MasterData\PositionService;
use App\Services\MasterData\SpreadsheetService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Jabatan dinamis per sekolah (bukan role akun). Fondasi workflow fase berikutnya. */
class PositionController extends Controller
{
    public function __construct(
        private readonly PositionService $positions,
        private readonly SpreadsheetService $sheets,
    ) {
    }

    private function position(Request $r): Position
    {
        $position = $r->route('position');
        abort_unless($position instanceof Position, 404);

        return $position;
    }

    public function index(Request $r)
    {
        $filters = $r->only(['search', 'category', 'active', 'sort']);
        $positions = $this->positions->query($filters)->withCount('assignments')->paginate(25)->withQueryString();

        return Inertia::render('School/Positions/Index', [
            'positions' => $positions,
            'filters' => $filters + ['search' => '', 'category' => '', 'active' => '', 'sort' => 'name'],
            'categories' => Position::CATEGORIES,
        ]);
    }

    public function show(Request $r)
    {
        $position = $this->position($r);
        $assignments = PersonPosition::with(['position', 'person:id,type,identifier,name', 'member.user:id,name'])
            ->where('position_id', $position->id)
            ->latest('id')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'year_name' => $a->year_name,
                'starts_on' => $a->starts_on?->toDateString(),
                'ends_on' => $a->ends_on?->toDateString(),
                'holder' => $a->person?->name ?? $a->member?->user?->name,
                'identifier' => $a->person?->identifier ?? $a->member?->nis,
                'kind' => $a->person ? $a->person->type : 'akun',
            ]);

        return Inertia::render('School/Positions/Show', [
            'position' => $position,
            'assignments' => $assignments,
        ]);
    }

    public function store(StorePositionRequest $r)
    {
        $position = $this->positions->save(new Position(), $r->validated());

        return redirect()->route('school.positions.show', $position)->with('status', 'Jabatan disimpan.');
    }

    public function update(StorePositionRequest $r)
    {
        $this->positions->save($this->position($r), $r->validated());

        return back()->with('status', 'Jabatan diperbarui.');
    }

    public function destroy(Request $r)
    {
        $this->positions->delete($this->position($r));

        return redirect()->route('school.positions.index')->with('status', 'Jabatan dihapus.');
    }

    /** Aktif/nonaktif tanpa menghapus penugasan lama (riwayat tetap utuh). */
    public function status(Request $r)
    {
        $d = $r->validate(['active' => ['required', 'boolean']]);
        $position = $this->position($r);
        $position->update(['is_active' => $d['active']]);

        return back()->with('status', 'Status jabatan diperbarui.');
    }

    public function template()
    {
        return $this->sheets->download('template-jabatan', [[
            'name' => 'Contoh Jabatan', 'category' => 'struktural', 'is_active' => '1',
        ]]);
    }

    public function import(Request $r)
    {
        $r->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:2048']]);

        try {
            [$head, $rows] = $this->sheets->read($r->file('file'));
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if (array_diff(['name'], $head)) {
            throw ValidationException::withMessages(['file' => 'Kolom name wajib ada.']);
        }
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi baris data.']);
        }

        $seen = [];
        $errors = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $data = ['name' => $row['name'] ?? '', 'category' => $row['category'] ?? 'struktural', 'is_active' => true];
            $v = validator($data, $this->positions->rules());
            if ($v->fails()) {
                $errors[] = "Baris {$line}: ".$v->errors()->first();
                continue;
            }
            $key = strtolower(trim($data['name']));
            if (isset($seen[$key])) {
                $errors[] = "Baris {$line}: name duplikat dalam file (baris {$seen[$key]}).";
                continue;
            }
            $seen[$key] = $line;
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 5)).(count($errors) > 5 ? ' ('.count($errors).' kesalahan)' : '')]);
        }

        $created = $updated = 0;
        DB::transaction(function () use ($rows, &$created, &$updated) {
            foreach ($rows as $row) {
                $position = Position::where('name', trim($row['name']))->first();
                $isNew = $position === null;
                $this->positions->save($position ?? new Position(), [
                    'name' => trim($row['name']),
                    'category' => in_array($row['category'] ?? '', Position::CATEGORIES, true) ? $row['category'] : 'struktural',
                    'is_active' => ! isset($row['is_active']) || filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN),
                ]);
                $isNew ? $created++ : $updated++;
            }
        });

        return back()->with('status', "Import selesai: {$created} baru, {$updated} diperbarui.");
    }

    public function export(Request $r)
    {
        $filters = $r->only(['search', 'category', 'active', 'sort']);
        $rows = $this->positions->query($filters)->withCount('assignments')->get()
            ->map(fn ($p) => [
                'name' => $p->name,
                'category' => $p->category,
                'is_active' => $p->is_active ? 'aktif' : 'nonaktif',
                'assignments' => $p->assignments_count,
            ])->all();

        return $this->sheets->download('data-jabatan', $rows ?: [['name' => '', 'category' => '', 'is_active' => '', 'assignments' => '']], $r->boolean('xlsx'));
    }
}
