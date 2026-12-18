<?php

namespace App\Services\Accounts;

use App\Models\School;
use App\Models\SchoolMember;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AccountImportService
{
    public const MAX_ROWS = 200;
    public const REQUIRED = ['name', 'email', 'role'];
    public const ALLOWED = ['name', 'email', 'role', 'nis'];

    public function __construct(protected AccountService $accounts)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function parse(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');

        if (! $handle) {
            throw ValidationException::withMessages(['file' => 'File tidak dapat dibaca.']);
        }

        $rows = [];

        try {
            $first = fgets($handle);

            if ($first === false || trim($first) === '') {
                throw ValidationException::withMessages(['file' => 'File kosong.']);
            }

            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $header = array_map(fn ($h) => Str::lower(trim((string) $h)), str_getcsv($first, $delimiter));

            $missing = array_diff(self::REQUIRED, $header);
            if ($missing) {
                throw ValidationException::withMessages(['file' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing)]);
            }

            $line = 1;
            while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;

                if (count(array_filter($data, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue; // baris kosong
                }

                $row = ['nis' => '', '_line' => $line];
                foreach ($header as $i => $col) {
                    if (in_array($col, self::ALLOWED, true)) {
                        $row[$col] = trim((string) ($data[$i] ?? ''));
                    }
                }
                $rows[] = $row;

                if (count($rows) > self::MAX_ROWS) {
                    throw ValidationException::withMessages(['file' => 'Maksimal '.self::MAX_ROWS.' baris per impor.']);
                }
            }
        } finally {
            fclose($handle);
        }

        if (! $rows) {
            throw ValidationException::withMessages(['file' => 'Tidak ada data di dalam file.']);
        }

        return $rows;
    }

    /** @return string[] daftar kesalahan; kosong berarti semua baris valid */
    public function validate(School $school, array $rows): array
    {
        $errors = [];
        $seenEmail = [];
        $seenNis = [];

        foreach ($rows as $row) {
            $d = $this->normalize($row);
            $line = $row['_line'];

            $v = Validator::make($d, [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email:rfc', 'max:150', 'not_regex:/[\r\n]/'], // mitigasi CVE-2026-48019
                'role' => ['required', Rule::in(AccountService::ROLES)],
                'nis' => [
                    'required_if:role,student', 'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/',
                    Rule::unique('school_members', 'nis')->where('school_id', $school->id),
                ],
            ]);

            if ($v->fails()) {
                foreach ($v->errors()->all() as $m) {
                    $errors[] = "Baris {$line}: {$m}";
                }
                continue;
            }

            $key = $d['email'].'|'.$d['role'];
            if (isset($seenEmail[$key])) {
                $errors[] = "Baris {$line}: email dan role sama dengan baris {$seenEmail[$key]}.";
            }
            $seenEmail[$key] ??= $line;

            if ($d['nis'] !== null) {
                if (isset($seenNis[$d['nis']])) {
                    $errors[] = "Baris {$line}: NIS sama dengan baris {$seenNis[$d['nis']]}.";
                }
                $seenNis[$d['nis']] ??= $line;
            }

            $sudahAda = SchoolMember::where('school_id', $school->id)
                ->where('role', $d['role'])
                ->whereHas('user', fn ($q) => $q->where('email', $d['email']))
                ->exists();

            if ($sudahAda) {
                $errors[] = "Baris {$line}: akun ini sudah terdaftar dengan role yang sama.";
            }
        }

        return $errors;
    }

    /** @return array{created:int, errors:string[]} */
    public function import(School $school, array $rows): array
    {
        $created = 0;
        $errors = [];

        foreach ($rows as $row) {
            $d = $this->normalize($row);

            try {
                $this->accounts->create($school, ['name' => $d['name'], 'email' => $d['email'], 'nis' => $d['nis']], $d['role']);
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

    protected function normalize(array $row): array
    {
        $role = Str::lower((string) ($row['role'] ?? ''));
        $nis = trim((string) ($row['nis'] ?? ''));

        return [
            'name' => (string) ($row['name'] ?? ''),
            'email' => Str::lower((string) ($row['email'] ?? '')),
            'role' => $role,
            'nis' => $role === 'student' && $nis !== '' ? $nis : null,
        ];
    }
}