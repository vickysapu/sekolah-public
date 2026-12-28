<?php
namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\{ClassName, Classroom, School, SchoolMember, SchoolPerson, User};
use App\Services\Academic\AcademicService;
use App\Services\AuditLogger;
use App\Services\Guardians\GuardianService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Password, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\{Rule, ValidationException};
use Inertia\Inertia;

class MasterDataController extends Controller
{
    private const TYPES = ['student', 'parent', 'teacher', 'employee'];
    private const BASE = ['nomor_induk', 'nama', 'email'];

    private function type(Request $r): string
    {
        $type = $r->input('type', 'student');
        abort_unless(in_array($type, self::TYPES, true), 422);
        return $type;
    }

    public function index(Request $r)
    {
        $type = $this->type($r);
        $people = SchoolPerson::where('type', $type)->orderBy('name')->paginate(50)->withQueryString();
        $extra = SchoolPerson::where('type', $type)->limit(500)->get()->flatMap(fn ($p) => array_keys($p->data ?? []))->unique()->values();

        return Inertia::render('School/MasterData/Index', [
            'type' => $type,
            'people' => $people,
            'columns' => collect(self::BASE)->merge($extra),
            'classNames' => ClassName::orderBy('grade')->orderBy('name')->get(['id', 'name', 'grade']),
            'classrooms' => Classroom::orderByDesc('year_name')->orderBy('name')->get(['id', 'year_name', 'name', 'grade']),
        ]);
    }

    private function save(string $type, array $row): void
    {
        $data = array_filter(array_diff_key($row, array_flip(self::BASE)), fn ($v) => $v !== '' && $v !== null);
        $p = SchoolPerson::firstOrNew(['type' => $type, 'identifier' => $row['nomor_induk']]);
        $p->fill(['name' => $row['nama'], 'email' => Str::lower($row['email'] ?? '') ?: null, 'data' => array_merge($p->data ?? [], $data)])->save();
    }

    private function check(array $row, string $label): void
    {
        $v = Validator::make($row, [
            'nomor_induk' => ['required', 'max:30', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'nama' => ['required', 'max:100'],
            'email' => ['nullable', 'email:rfc', 'max:150', 'not_regex:/[\r\n]/'],
        ]);
        if ($v->fails()) {
            throw ValidationException::withMessages(['file' => $label.$v->errors()->first()]);
        }
    }

    public function store(Request $r)
    {
        $type = $this->type($r);
        $row = $r->only([...self::BASE, 'telepon', 'kelas', 'nis_anak']);
        $this->check($row, '');
        $this->save($type, $row);
        return back()->with('status', 'Data disimpan.');
    }

    public function import(Request $r)
    {
        $type = $this->type($r);
        $r->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']]);
        $h = fopen($r->file('file')->getRealPath(), 'r');
        $first = preg_replace('/^\xEF\xBB\xBF/', '', (string) fgets($h));
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $head = array_map(fn ($c) => Str::snake(Str::lower(trim($c))), str_getcsv($first, $sep));
        if (array_diff(['nomor_induk', 'nama'], $head)) {
            throw ValidationException::withMessages(['file' => 'Kolom nomor_induk dan nama wajib ada.']);
        }
        $rows = [];
        while (($line = fgetcsv($h, 0, $sep)) !== false) {
            if (! array_filter($line)) continue;
            $row = array_combine($head, array_map('trim', array_slice(array_pad($line, count($head), ''), 0, count($head))));
            $this->check($row, 'Baris '.(count($rows) + 2).': ');
            $rows[] = $row;
            if (count($rows) > 500) throw ValidationException::withMessages(['file' => 'Maksimal 500 baris.']);
        }
        fclose($h);
        DB::transaction(fn () => array_map(fn ($row) => $this->save($type, $row), $rows));
        AuditLogger::record('masterdata.imported', null, ['type' => $type, 'rows' => count($rows)]);
        return back()->with('status', count($rows).' baris diimpor.');
    }

    private function csv(string $name, array $rows)
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $row) {
                // cegah formula injection di Excel
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'".$v : $v, $row));
            }
        }, $name, ['Content-Type' => 'text/csv']);
    }

    public function export(Request $r)
    {
        $type = $this->type($r);
        $cols = array_values(array_filter((array) $r->query('columns', self::BASE), 'is_string')) ?: self::BASE;
        $rows = SchoolPerson::where('type', $type)->orderBy('name')->get()->map(function ($p) use ($cols) {
            $all = ['nomor_induk' => $p->identifier, 'nama' => $p->name, 'email' => $p->email] + ($p->data ?? []);
            return array_map(fn ($c) => $all[$c] ?? '', $cols);
        })->all();
        AuditLogger::record('masterdata.exported', null, ['type' => $type, 'columns' => $cols]);
        return $this->csv("data-{$type}.csv", [$cols, ...$rows]);
    }

    /** Buat akun untuk baris yang belum punya akun; hasilnya CSV username + tautan aktivasi (7 hari). */
    public function generate(Request $r, GuardianService $guardians)
    {
        $type = $this->type($r);
        $school = School::findOrFail(Tenant::id());
        $out = [['nomor_induk', 'nama', 'username', 'tautan_aktivasi']];

        foreach (SchoolPerson::where('type', $type)->whereNull('member_id')->limit(200)->get() as $p) {
            [$user, $member, $new] = DB::transaction(function () use ($p, $type, $school) {
                $user = $p->email ? User::where('email', $p->email)->first() : null;
                $new = ! $user;
                if ($new) {
                    $base = Str::limit(Str::slug($type === 'student' ? $p->identifier : $p->name, '.'), 20, '').'.'.$school->code;
                    for ($name = $base, $i = 1; User::where('username', $name)->exists(); $i++) $name = $base.$i;
                    $user = new User(['name' => $p->name, 'username' => $name, 'email' => $p->email ?: "{$name}@akun.invalid", 'password' => Hash::make(Str::random(40))]);
                    $user->status = 'invited';
                    $user->save();
                }
                $member = SchoolMember::where('school_id', $school->id)->where('user_id', $user->id)->where('role', $type)->first()
                    ?? $school->members()->create(['user_id' => $user->id, 'role' => $type, 'nis' => $type === 'student' ? $p->identifier : null]);
                $p->update(['member_id' => $member->id]);
                return [$user, $member, $new];
            });

            $link = $new ? route('activation.show', ['token' => Password::broker('invitations')->createToken($user), 'email' => $user->email]) : 'sudah punya akun';
            $out[] = [$p->identifier, $p->name, $user->username, $link];

            // relasi wali dibuat berstatus pending; admin tetap harus memverifikasi
            if ($type === 'parent' && ($nis = $p->data['nis_anak'] ?? null)) {
                $child = SchoolMember::where('school_id', $school->id)->where('role', 'student')->where('nis', $nis)->first();
                if ($child) {
                    try { $guardians->link($child->id, $member->id, 'wali'); } catch (ValidationException) {}
                }
            }
        }
        AuditLogger::record('masterdata.accounts_generated', null, ['type' => $type, 'count' => count($out) - 1]);
        return $this->csv("akun-{$type}.csv", $out);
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
