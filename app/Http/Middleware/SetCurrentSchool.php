<?php

namespace App\Http\Middleware;

use App\Support\Tenant;
use Closure;
use Illuminate\Http\Request;

class SetCurrentSchool
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user && $user->status === 'active', 403);

        $memberships = $user->memberships()->with('school')->where('status', 'active')->get();

        $schoolId = $request->session()->get('school_id');

        if (! $schoolId && $memberships->count() > 1) {
            return redirect()->route('school.select');
        }

        if (! $schoolId && $memberships->count() === 1) {
            $schoolId = $memberships->first()->school_id;
            $request->session()->put('school_id', $schoolId);
        }

        // Selalu diverifikasi ulang ke database, tidak percaya nilai session begitu saja.
        $member = $memberships->firstWhere('school_id', $schoolId);

        abort_unless($member && $member->school->status === 'active', 403, 'Akses sekolah tidak valid.');

        Tenant::set($member->school_id);
        $request->attributes->set('membership', $member);

        return $next($request);
    }

    public function terminate(Request $request, $response): void
    {
        Tenant::forget();
    }
}