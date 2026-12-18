<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function edit()
    {
        $school = School::findOrFail(Tenant::id());
        $s = $school->settings ?? [];

        return Inertia::render('School/Settings', [
            'school' => ['name' => $school->name],
            'settings' => [
                'contact_email' => $s['contact_email'] ?? '',
                'contact_phone' => $s['contact_phone'] ?? '',
                'academic_year' => $s['academic_year'] ?? '',
                'has_logo' => ! empty($s['logo']),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'contact_email' => ['nullable', 'email:rfc', 'max:150', 'not_regex:/[\r\n]/'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'academic_year' => ['nullable', 'regex:/^\d{4}\/\d{4}$/'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
        ]);

        $school = School::findOrFail(Tenant::id());
        $settings = $school->settings ?? [];

        foreach (['contact_email', 'contact_phone', 'academic_year'] as $k) {
            $settings[$k] = $data[$k] ?? null;
        }

        if ($request->hasFile('logo')) {
            if (! empty($settings['logo'])) {
                Storage::disk('local')->delete($settings['logo']);
            }
            $settings['logo'] = $request->file('logo')->store("school-logos/{$school->id}", 'local');
        }

        $school->settings = $settings;
        $school->save();

        AuditLogger::record('school.settings_updated', $school, ['logo_changed' => $request->hasFile('logo')]);

        return back()->with('status', 'Pengaturan disimpan.');
    }

    public function logo()
    {
        $path = (School::findOrFail(Tenant::id())->settings ?? [])['logo'] ?? null;

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }
}