<?php

namespace App\Http\Middleware;

use App\Support\Permissions;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user(),
                'nav' => function () use ($request) {
                    if (! $user = $request->user()) {
                        return null;
                    }
                    // /dashboard dan /profile tidak melewati middleware school
                    $member = $request->attributes->get('membership');
                    if (! $member) {
                        $all = $user->memberships()->where('status', 'active')->get();
                        $member = $all->firstWhere('school_id', $request->session()->get('school_id'))
                            ?? ($all->count() === 1 ? $all->first() : null);
                    }

                    return [
                        'isSchoolAdmin' => $member?->role === 'admin',
                        'role' => $member?->role,
                        'permissions' => Permissions::forMember($member),
                        'routes' => Permissions::routesFor($member),
                    ];
                },
            ],
            'flash' => ['status' => fn () => $request->session()->get('status')],
            'ziggy' => fn () => array_merge((new Ziggy)->toArray(), ['location' => $request->url()]),
        ]);
    }
}
