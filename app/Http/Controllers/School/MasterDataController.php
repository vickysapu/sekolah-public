<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\StorePersonRequest;
use App\Http\Requests\School\UpdatePersonStatusRequest;
use App\Models\{ClassName, Classroom, Position, SchoolMember, SchoolPerson, StudentGuardian};
use App\Services\Academic\AcademicService;
use App\Services\AuditLogger;
use App\Services\Guardians\GuardianService;
use App\Services\MasterData\PersonService;
use App\Services\MasterData\SpreadsheetService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Fase 1 — Data master siswa / guru / karyawan / orang tua.
 * Otorisasi per tindakan lewat middleware `permission` (peta route->permission dari database);
 * kepemilikan data dijaga global scope BelongsToSchool + Tenant::id().
 */
class MasterDataController extends Controller
{
    private const TYPES = ['student', 'parent', 'teacher', 'employee'];

    public function __construct(
        private readonly PersonService $people,
        private readonly SpreadsheetService $sheets,
    ) {
    }

    private function type(Request $r): string
    {
        $type = $r->input('type', 'student');
        abort_unless(in_array($type, self::TYPES, true), 422);

        return $type;
    }

    /** Person dalam tenant ini saja - fail-404 bila ID sekolah lain dikirim (route binding memakai global scope). */
    private function person(Request $r): SchoolPerson
    {
        $person = $r->route('person');
        abort_unless($person instanceof SchoolPerson && $person->type === $this->type($r), 404);

        return $person;
    }

    public function index(Request $r)
    {
        $type = $this->type($r);
        $filters = $r->only(['search', 'status', 'kelas', 'sort']);
        $people = $this->people->query($type, $filters)->paginate(25)->withQueryString();

        $extra = SchoolPerson::where('type', $type)->limit(500)->get()
            ->flatMap(fn ($p) => array_keys($p->data ?? []))->unique()->values();

        return Inertia::render('School/MasterData/Index', [
            'type' => $type,
            'people' => $people,
            'columns' => collect(PersonService::BASE)->merge($extra),
            'statuses' => PersonService::allowedStatuses($type),
            'filters' => $filters + ['search' => '', 'status' => '', 'kelas' => '', 'sort' => 'name'],
            'classNames' => ClassName::orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade']),
            'classrooms' => Classroom::orderByDesc('year_name')->orderBy('name')->get(['id', 'year_name', 'name', 'grade']),
            'positions' => in_array($type, ['teacher', 'employee'], true)
                ? Position::where('is_active', true)->orderBy('name')->get(['id', 'name', 'category'])
                : [],
        ]);
    }

    public function show(Request $r)
    {
        $person = $this->person($r);
        $person->load(['positions.position', 'statusHistories.changedBy']);

        $children = [];
        if ($person->type === 'parent' && $person->member_id) {
            $links = StudentGuardian::where('parent_member_id', $person->member_id)
                ->whereIn('status', ['pending', 'verified'])->with('studentMember.user:id,name')->get();
            $children = $links->map(function ($g) {
                $student = SchoolPerson::where('type', 'student')->where('member_id', $g->student_member_id)->first();

                return [
                    'guardian_id' => $g->id,
                    'member_id' => $g->student_member_id,
                    'relation' => $g->relation,
                    'status' => $g->status,
                    'nis' => $student?->identifier ?? $g->studentMember?->nis,
                    'nama' => $student?->name ?? $g->studentMember?->user?->name,
                ];
            })->all();
        }

        $guardians = [];
        if ($person->type === 'student' && $person->member_id) {
            $guardians = StudentGuardian::where('student_member_id', $person->member_id)
                ->whereIn('status', ['pending', 'verified'])->with('parentMember.user:id,name')->get()
                ->map(fn ($g) => [
                    'guardian_id' => $g->id,
                    'member_id' => $g->parent_member_id,
                    'relation' => $g->relation,
                    'status' => $g->status,
                    'nama' => SchoolPerson::where('type', 'parent')->where('member_id', $g->parent_member_id)->value('name')
                        ?? $g->parentMember?->user?->name,
                ])->all();
        }

        return Inertia::render('School/MasterData/Show', [
            'type' => $person->type,
            'person' => $person,
            'children' => $children,
            'guardians' => $guardians,
            'account' => $person->member_id
                ? SchoolMember::with('user:id,name,username,email,status')->find($person->member_id)
                : null,
        ]);
    }

    public function store(StorePersonRequest $r)
    {
        $type = $this->type($r);
        $person = $this->people->save(new SchoolPerson(['type' => $type]), $r->payload());

        return redirect()
            ->route('school.master.show', ['type' => $type, 'person' => $person->id])
            ->with('status', 'Data disimpan.');
    }

    public function update(StorePersonRequest $r)
    {
        $person = $this->person($r);
        $this->people->save($person, $r->payload());

        return back()->with('status', 'Data diperbarui.');
    }

    public function destroy(Request $r)
    {
        $person = $this->person($r);
        $this->people->delete($person);

        return redirect()->route('school.master.index', ['type' => $person->type])->with('status', 'Data dihapus.');
    }

    /** Aktifkan / nonaktifkan / ubah status dengan riwayat. */
    public function status(Request $r, UpdatePersonStatusRequest $v)
    {
        $person = $this->person($r);
        $this->people->setStatus($person, $v->validated()['status'], $v->validated()['alasan'] ?? null);

        return back()->with('status', 'Status diperbarui.');
    }

    /** Hubungkan orang tua <-> siswa (memakai GuardianService existing; relasi tetap pending s.d. diverifikasi). */
    public function linkChild(Request $r, GuardianService $guardians)
    {
        $person = $this->person($r); // orang tua
        [$child, $relation] = $this->resolveChild($r);
        $guardians->link($child->id, $this->ensureParentMember($person)->id, $relation);

        return back()->with('status', 'Relasi dibuat (menunggu verifikasi).');
    }

    public function unlinkChild(Request $r, GuardianService $guardians)
    {
        $person = $this->person($r);
        $link = StudentGuardian::where('id', $r->input('guardian_id'))
            ->where('parent_member_id', $person->member_id)
            ->firstOrFail();
        $guardians->revoke($link);

        return back()->with('status', 'Relasi dicabut.');
    }

    private function resolveChild(Request $r): array
    {
        $d = $r->validate([
            'siswa' => ['required', 'max:30'],
            'relation' => ['required', Rule::in(StudentGuardian::RELATIONS)],
        ]);

        $child = SchoolMember::where('role', 'student')
            ->where('school_id', Tenant::id())
            ->where(function ($q) use ($d) {
                $q->where('nis', $d['siswa'])
                ->orWhereHas('user', fn ($u) => $u->where('name', $d['siswa']));
            })
            ->first();

        if (! $child) {
            $sp = SchoolPerson::where('type', 'student')
                ->where('identifier', $d['siswa'])
                ->first();
            if ($sp) {
                $child = $this->ensureStudentMember($sp);
            }
        }

        if (! $child || $child->status !== 'active') {
            throw ValidationException::withMessages(['siswa' => 'Siswa tidak ditemukan atau tidak aktif di sekolah ini.']);
        }

        return [$child, $d['relation']];
    }

    private function ensureStudentMember(SchoolPerson $person): ?SchoolMember
    {
        if ($person->member_id && ($m = SchoolMember::find($person->member_id))) {
            return $m;
        }
        [, $member] = $this->people->generateAccount($person);
        $person->refresh();

        return $member;
    }

    private function ensureParentMember(SchoolPerson $person): SchoolMember
    {
        if ($person->member_id && ($m = SchoolMember::find($person->member_id))) {
            return $m;
        }
        [, $member] = $this->people->generateAccount($person);

        return $member;
    }

    /** Import CSV/XLSX. Upsert per nomor induk dalam tenant; laporan created/updated. */
    public function import(Request $r)
    {
        $type = $this->type($r);
        $r->validate(['file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:2048']]);

        try {
            [$head, $rows] = $this->sheets->read($r->file('file'));
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        if (array_diff(['nomor_induk', 'nama'], $head)) {
            throw ValidationException::withMessages(['file' => 'Kolom nomor_induk dan nama wajib ada.']);
        }
        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi baris data.']);
        }

        // validasi semua baris dulu (deteksi duplikat dalam file & error per baris)
        $seen = [];
        $errors = [];
        foreach ($rows as $i => $row) {
            $line = $i + 2;
            $v = validator($row, $this->people->rules(null, $type));
            if ($v->fails()) {
                $errors[] = "Baris {$line}: ".$v->errors()->first();
                continue;
            }
            $key = strtolower(trim((string) $row['nomor_induk']));
            if (isset($seen[$key])) {
                $errors[] = "Baris {$line}: nomor_induk duplikat dalam file (baris {$seen[$key]}).";
                continue;
            }
            $seen[$key] = $line;
        }
        if ($errors) {
            throw ValidationException::withMessages(['file' => implode(' ', array_slice($errors, 0, 5)).(count($errors) > 5 ? ' ('.count($errors).' kesalahan)' : '')]);
        }

        $created = $updated = 0;
        DB::transaction(function () use ($rows, $type, &$created, &$updated) {
            foreach ($rows as $row) {
                $this->people->importRow($type, $row) === 'created' ? $created++ : $updated++;
            }
        });

        AuditLogger::record('masterdata.imported', null, ['type' => $type, 'created' => $created, 'updated' => $updated]);

        return back()->with('status', "Import selesai: {$created} baru, {$updated} diperbarui.");
    }

    /** Template import sesuai kolom modul. */
    public function template(Request $r)
    {
        $type = $this->type($r);

        return $this->sheets->download("template-{$type}", [[
            'nomor_induk' => $type === 'student' ? '1001' : 'GD-001',
            'nama' => 'Contoh Nama',
            'email' => 'contoh@email.test',
            'telepon' => '08123456789',
            'status' => 'aktif',
            'kelas' => $type === 'student' ? '7A' : null,
            'nis_anak' => $type === 'parent' ? '1001' : null,
        ]], $r->boolean('xlsx'));
    }

    /** Export mengikuti filter pencarian yang sama dengan index. */
    public function export(Request $r)
    {
        $type = $this->type($r);
        $filters = $r->only(['search', 'status', 'kelas', 'sort']);
        $cols = array_values(array_filter((array) $r->query('columns', PersonService::BASE), 'is_string')) ?: PersonService::BASE;

        $rows = $this->people->query($type, $filters)->get()->map(function ($p) use ($cols) {
            $all = ['nomor_induk' => $p->identifier, 'nama' => $p->name, 'email' => $p->email, 'status' => $p->status] + ($p->data ?? []);

            return array_combine($cols, array_map(fn ($c) => $all[$c] ?? '', $cols));
        })->all();

        AuditLogger::record('masterdata.exported', null, ['type' => $type, 'rows' => count($rows)]);

        return $this->sheets->download("data-{$type}", $rows ?: [array_fill_keys($cols, '')], $r->boolean('xlsx'));
    }

    /** Buat akun untuk baris yang belum punya; hasilnya CSV username + tautan aktivasi (7 hari). */
    public function generate(Request $r)
    {
        $type = $this->type($r);
        $out = [['nomor_induk', 'nama', 'username', 'tautan_aktivasi']];
        $guardians = app(GuardianService::class);

        foreach (SchoolPerson::where('type', $type)->whereNull('member_id')->limit(200)->get() as $p) {
            [$user, , $new] = $this->people->generateAccount($p);
            $link = $new
                ? route('activation.show', ['token' => \Illuminate\Support\Facades\Password::broker('invitations')->createToken($user), 'email' => $user->email])
                : 'sudah punya akun';
            $out[] = [$p->identifier, $p->name, $user->username, $link];

            // relasi wali dibuat berstatus pending; admin tetap harus memverifikasi
            if ($type === 'parent' && ($nis = $p->data['nis_anak'] ?? null)) {
                $child = SchoolMember::where('school_id', Tenant::id())->where('role', 'student')->where('nis', $nis)->first();
                if ($child) {
                    try {
                        $guardians->link($child->id, $p->fresh()->member_id, 'wali');
                    } catch (ValidationException) {
                    }
                }
            }
        }

        AuditLogger::record('masterdata.accounts_generated', null, ['type' => $type, 'count' => count($out) - 1]);

        return $this->sheets->download("akun-{$type}", array_map(fn ($row) => array_combine(['nomor_induk', 'nama', 'username', 'tautan_aktivasi'], $row), $out));
    }

    public function storeClassName(Request $r)
    {
        ClassName::create($r->validate([
            'name' => ['required', 'max:50', Rule::unique('class_names', 'name')->where('school_id', Tenant::id())],
            'grade' => ['required', 'max:10'],
        ]));

        return back()->with('status', 'Nama kelas disimpan.');
    }

    public function storeClassroom(Request $r, AcademicService $service)
    {
        $d = $r->validate(['class_name_id' => ['required', 'integer'], 'year_name' => ['required', 'regex:/^\d{4}\/\d{4}$/']]);
        $c = ClassName::findOrFail($d['class_name_id']);
        $service->createClassroom(['year_name' => $d['year_name'], 'name' => $c->name, 'grade' => $c->grade]);

        return back()->with('status', 'Kelas dibuat.');
    }
}
