<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StoreVendorRequest;
use App\Models\Vendor;
use App\Services\AuditLogger;
use App\Services\MasterData\SpreadsheetService;
use App\Services\MasterData\VendorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Data master vendor. Otorisasi via middleware permission; tenant via global scope. */
class VendorController extends Controller
{
    public function __construct(
        private readonly VendorService $vendors,
        private readonly SpreadsheetService $sheets,
    ) {
    }

    private function vendor(Request $r): Vendor
    {
        $vendor = $r->route('vendor');
        abort_unless($vendor instanceof Vendor, 404); // binding memakai global scope => hanya sekolah aktif

        return $vendor;
    }

    public function index(Request $r)
    {
        $filters = $r->only(['search', 'status', 'category', 'sort']);
        $vendors = $this->vendors->query($filters)->paginate(25)->withQueryString();

        return Inertia::render('School/Vendors/Index', [
            'vendors' => $vendors,
            'filters' => $filters + ['search' => '', 'status' => '', 'category' => '', 'sort' => 'name'],
            'statuses' => Vendor::STATUSES,
            'categories' => Vendor::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function show(Request $r)
    {
        return Inertia::render('School/Vendors/Show', ['vendor' => $this->vendor($r)]);
    }

    public function store(StoreVendorRequest $r)
    {
        $vendor = $this->vendors->save(new Vendor(), $r->validated());

        return redirect()->route('school.vendors.show', $vendor)->with('status', 'Vendor disimpan.');
    }

    public function update(StoreVendorRequest $r)
    {
        $this->vendors->save($this->vendor($r), $r->validated());

        return back()->with('status', 'Vendor diperbarui.');
    }

    public function destroy(Request $r)
    {
        $this->vendors->delete($this->vendor($r));

        return redirect()->route('school.vendors.index')->with('status', 'Vendor dihapus.');
    }

    public function status(Request $r)
    {
        $d = $r->validate(['status' => ['required', Rule::in(Vendor::STATUSES)]]);
        $vendor = $this->vendor($r);
        $vendor->update(['status' => $d['status']]);
        AuditLogger::record('vendor.status_changed', $vendor, ['status' => $d['status']]);

        return back()->with('status', 'Status vendor diperbarui.');
    }

    public function template()
    {
        return $this->sheets->download('template-vendor', [[
            'code' => 'VRD-001', 'name' => 'CV Contoh Sejahtera', 'npwp' => '01.234.567.8-901.000',
            'category' => 'ATK', 'contact_person' => 'Budi', 'email' => 'sales@contoh.test',
            'phone' => '081234567890', 'address' => 'Jl. Contoh No. 1', 'bank_account' => 'BCA 1234567890 a.n. CV Contoh',
            'status' => 'aktif',
        ]]);
    }

    /** Import CSV/XLSX vendor. Upsert per kode dalam tenant, laporan created/updated. */
    public function import(Request $r)
    {
        $r->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:2048']]);

        try {
            [$head, $rows] = $this->sheets->read($r->file('file'));
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if (array_diff(['code', 'name'], $head)) {
            throw ValidationException::withMessages(['file' => 'Kolom code dan name wajib ada.']);
        }
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi baris data.']);
        }

        $seen = [];
        $errors = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $v = validator($row, $this->vendors->rules());
            if ($v->fails()) {
                $errors[] = "Baris {$line}: ".$v->errors()->first();
                continue;
            }
            $key = strtoupper(trim((string) $row['code']));
            if (isset($seen[$key])) {
                $errors[] = "Baris {$line}: code duplikat dalam file (baris {$seen[$key]}).";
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
                $vendor = Vendor::where('code', strtoupper(trim($row['code'])))->first();
                $isNew = $vendor === null;
                $this->vendors->save($vendor ?? new Vendor(), array_filter($row, fn ($v) => $v !== '' && ! is_array($v)));
                $isNew ? $created++ : $updated++;
            }
        });

        AuditLogger::record('vendor.imported', null, ['created' => $created, 'updated' => $updated]);

        return back()->with('status', "Import selesai: {$created} baru, {$updated} diperbarui.");
    }

    public function export(Request $r)
    {
        $filters = $r->only(['search', 'status', 'category', 'sort']);
        $cols = ['code', 'name', 'category', 'contact_person', 'email', 'phone', 'address', 'npwp', 'bank_account', 'status'];

        $rows = $this->vendors->query($filters)->get()
            ->map(fn ($v) => array_combine($cols, array_map(fn ($c) => (string) ($v->$c ?? ''), $cols)))
            ->all();

        AuditLogger::record('vendor.exported', null, ['rows' => count($rows)]);

        return $this->sheets->download('data-vendor', $rows ?: [array_fill_keys($cols, '')], $r->boolean('xlsx'));
    }
}
