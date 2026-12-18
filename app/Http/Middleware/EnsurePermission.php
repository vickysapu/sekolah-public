<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string ...$permissions)
    {
        $member = $request->attributes->get('membership');

        foreach ($permissions as $permission) {
            abort_unless(Permissions::allows($member, $permission), 403);
        }

        return $next($request);
    }
}