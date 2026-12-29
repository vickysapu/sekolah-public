<?php

namespace App\Services\Accounts;

use App\Models\School;
use App\Models\SchoolMember;
use App\Services\Roles\RoleService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AccountImportService
{
    public const MAX_ROWS = 200;
    public const REQUIRED = ['name', 'email', 'role'];
    public const ALLOWED = ['name', 'email', 'role', 'nis'];

    public function __construct(protected AccountService $accounts, protected RoleService $roles)
    {
    }

    public function parse(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if (! $handle) {
            $this->fail('File tidak dapat dibaca.');
        }

        $rows = [];
        try {
            $first = fgets($handle);
            if ($first === false || trim($first) === '') {
                $this->fail('File kosong.');
            }

            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $header = array_map(fn ($h) => Str::lower(trim((string) $h)), str_getcsv($first, $delimiter));

            if ($missing = array_diff(self::REQUIRED, $header)) {
                $this->fail('Kolom wajib tidak ditemukan: '.implode(', ', $missing));
            }

            $line = 1;
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;
                if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }
                $row = ['nis' => '', '_line' => $line];
                foreach ($header as $i => $col) {
                    if (in_array($col, self::ALLOWED, true)) {
                        $row[$col] = trim((string) ($data[$i] ?? ''));
                    }
                }
                $rows[] = $row;
                if (count($rows) > self::MAX_ROWS) {
                    $this->fail('Maksimal '.self::MAX_ROWS.' baris per impor.');
                }
            }
        } finally {
            fclose($handle);
        }

        if (! $rows) {
            $this->fail('Tidak ada data di dalam file.');
        }

        return $rows;
    }

    public function validate(School $school, array $rows, ?SchoolMember $actor = null): array
    {
        $errors = [];
        $seenEmail = [];
        $seenNis = [];

        foreach ($rows as $row) {
            $line = $row['_line'];
            [$d, $role] = $this->normalize($school, $row);

            $v = Validator::make($d, [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email:rfc', 'max:150', 'not_regex:/[\r\n]/'],
                'nis' => [
                    Rule::requiredIf($role?->base_type === 'student'), 'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/',
                    Rule::unique('school_members', 'nis')->where('school_id', $school->id),
                ],
            ]);

            $messages = $v->fails() ? $v->errors()->all() : [];
            if (! $role || $role->key === 'admin' || ($actor && ! $this->roles->canAssign($actor, $role))) {
                $messages[] = 'role tidak dikenal atau tidak boleh Anda berikan.';
            }
            if ($messages) {
                foreach ($messages as $m) {
                    $errors[] = "Baris {$line}: {$m}";
                }
                continue;
            }

            $key = $d['email'].'|'.$role->base_type;
            if (isset($seenEmail[$key])) {
                $errors[] = "Baris {$line}: email dan tipe role sama dengan baris {$seenEmail[$key]}.";
            }
            $seenEmail[$key] ??= $line;

            if ($d['nis'] !== null) {
                if (isset($seenNis[$d['nis']])) {
                    $errors[] = "Baris {$line}: NIS sama dengan baris {$seenNis[$d['nis']]}.";
                }
                $seenNis[$d['nis']] ??= $line;
            }

            if (SchoolMember::where('school_id', $school->id)->where('role', $role->base_type)
                ->whereHas('user', fn ($q) => $q->where('email', $d['email']))->exists()) {
                $errors[] = "Baris {$line}: akun ini sudah terdaftar dengan tipe role yang sama.";
            }
        }

        return $errors;
    }

    public function import(School $school, array $rows): array
    {
        $created = 0;
        $errors = [];

        foreach ($rows as $row) {
            [$d, $role] = $this->normalize($school, $row);
            try {
                $this->accounts->create($school, $d, $role->key);
                $created++;
            } catch (ValidationException $e) {
                $errors[] = "Baris {$row['_line']}: ".collect($e->errors())->flatten()->first();
            } catch (Throwable $e) {
                report($e);
                $errors[] = "Baris {$row['_line']}: gagal diproses.";
            }
        }

        return ['created' => $created, 'errors' => $errors];
    }

    protected function normalize(School $school, array $row): array
    {
        $role = $this->accounts->findRole($school, (string) ($row['role'] ?? ''));
        $nis = trim((string) ($row['nis'] ?? ''));

        return [[
            'name' => (string) ($row['name'] ?? ''),
            'email' => Str::lower((string) ($row['email'] ?? '')),
            'nis' => $role?->base_type === 'student' && $nis !== '' ? $nis : null,
        ], $role];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
