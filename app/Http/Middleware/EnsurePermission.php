<?php
namespace App\Http\Middleware;

use App\Support\Permissions;
use Closure;
use Illuminate\Http\Request;

class EnsurePermission
{
    public function handle(Request $request, Closure $next)
    {
        // route yang belum diarahkan ke permission mana pun = tertutup
        abort_unless(Permissions::route($request->attributes->get('membership'), (string) $request->route()->getName()), 403);

        return $next($request);
    }
}
