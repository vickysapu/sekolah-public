<?php

namespace App\Services\Schools;

use App\Models\School;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SchoolRegistrationService
{
    /** @param UploadedFile[] $files */
    public function register(array $data, array $files): School
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($data, $files, &$stored) {
                $user = new User([
                    'name' => $data['admin_name'],
                    'username' => $data['admin_username'],
                    'email' => $data['admin_email'],
                    'password' => Hash::make($data['password']),
                ]);
                $user->status = 'pending';
                $user->save();

                $school = new School([
                    'name' => $data['name'],
                    'code' => $this->uniqueCode(),
                    'npsn' => $data['npsn'] ?? null,
                    'level' => $data['level'],
                    'profile' => [
                        'ownership' => $data['ownership'],
                        'address' => $data['address'],
                        'city' => $data['city'],
                        'province' => $data['province'],
                        'phone' => $data['school_phone'],
                        'email' => $data['school_email'],
                        'responsible_name' => $data['responsible_name'],
                        'responsible_position' => $data['responsible_position'],
                        'responsible_phone' => $data['responsible_phone'],
                        'teacher_count' => (int) $data['teacher_count'],
                        'student_count' => (int) $data['student_count'],
                    ],
                ]);
                $school->status = 'submitted';
                $school->save();

                $documents = [];
                foreach ($files as $file) {
                    $path = $file->store("school-documents/{$school->id}", 'local');
                    $stored[] = $path;
                    $documents[] = [
                        'path' => $path,
                        'name' => $file->getClientOriginalName(),
                        'size' => $file->getSize(),
                    ];
                }
                $school->documents = $documents;
                $school->save();

                $school->members()->create(['user_id' => $user->id, 'role' => 'admin', 'status' => 'pending']);

                return $school;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored); // jangan tinggalkan file yatim
            throw $e;
        }
    }

    protected function uniqueCode(): string
    {
        do {
            $code = Str::lower(Str::random(6));
        } while (School::where('code', $code)->exists());

        return $code;
    }
}