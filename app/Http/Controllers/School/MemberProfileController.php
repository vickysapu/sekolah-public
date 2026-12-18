<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\SchoolMember;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MemberProfileController extends Controller
{
    /** Field profil yang boleh diisi per role (daftar putih). */
    public const FIELDS = [
        'teacher' => ['nip' => ['nullable', 'string', 'max:30'], 'phone' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:300']],
        'student' => ['birth_date' => ['nullable', 'date', 'before:today'], 'gender' => ['nullable', 'in:L,P'], 'entry_year' => ['nullable', 'integer', 'between:1990,2100']],
        'parent' => ['phone' => ['nullable', 'string', 'max:30'], 'occupation' => ['nullable', 'string', 'max:100']],
        'admin' => [],
    ];

    public function edit(int $id)
    {
        $m = $this->find($id);

        return Inertia::render('School/Members/Edit', [
            'member' => [
                'id' => $m->id, 'name' => $m->user->name, 'role' => $m->role,
                'nisn' => $m->nisn, 'profile' => $m->profile ?? (object) [],
            ],
            'fields' => array_keys(self::FIELDS[$m->role] ?? []),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $m = $this->find($id);
        $fields = self::FIELDS[$m->role] ?? [];

        $rules = $fields;
        if ($m->role === 'student') {
            $rules['nisn'] = ['nullable', 'regex:/^\d{10}$/',
                Rule::unique('school_members', 'nisn')->where('school_id', Tenant::id())->ignore($m->id)];
        }

        $data = $request->validate($rules);

        $m->nisn = $data['nisn'] ?? $m->nisn;
        $m->profile = array_intersect_key($data, $fields);
        $m->save();

        // hanya nama field yang dicatat, bukan nilainya (data pribadi)
        AuditLogger::record('member.profile_updated', $m, ['fields' => array_keys($data)]);

        return back()->with('status', 'Profil disimpan.');
    }

    protected function find(int $id): SchoolMember
    {
        // dicari di dalam sekolah aktif: ID sekolah lain menghasilkan 404
        return SchoolMember::where('school_id', Tenant::id())->with('user:id,name')->findOrFail($id);
    }
}