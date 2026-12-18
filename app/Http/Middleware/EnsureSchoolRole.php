<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureSchoolRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $member = $request->attributes->get('membership');

        abort_unless($member && in_array($member->role, $roles, true), 403);

        return $next($request);
    }
}