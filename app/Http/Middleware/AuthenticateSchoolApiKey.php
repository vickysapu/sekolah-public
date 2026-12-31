<?php

namespace App\Http\Middleware;

use App\Models\School;
use App\Models\SchoolApiKey;
use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

class AuthenticateSchoolApiKey
{
    public function handle(Request $request, Closure $next, ?string $scope = null)
    {
        $token = $request->bearerToken();
        abort_unless($token, 401, 'API token diperlukan.');

        $key = SchoolApiKey::withoutGlobalScopes()
            ->where('key_hash', hash('sha256', $token))
            ->first();

        abort_unless($key && $key->isActive(), 401, 'API token tidak valid atau sudah kedaluwarsa.');

        $school = School::find($key->school_id);
        abort_unless($school && $school->status === 'active', 403, 'Sekolah tidak aktif.');

        if ($scope !== null && ! $key->hasScope($scope)) {
            abort(403, 'Scope API tidak mencukupi.');
        }

        $izin = ['academic.read' => 'api.classrooms', 'students.read' => 'api.students'][$scope] ?? null;
        abort_unless($izin && in_array($izin, \App\Support\Permissions::forSchool($school->id), true), 403, 'Sekolah belum diberi izin API.');

        $key->forceFill(['last_used_at' => now()])->save();
        Tenant::set($school->id);
        $request->attributes->set('api_key', $key);

        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        Tenant::forget();
    }
}
