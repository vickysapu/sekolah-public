<?php

namespace App\Http\Middleware;

use App\Models\SchoolMember;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user(),
                'nav' => fn () => $this->navigation($request),
            ],
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
            ],
            'ziggy' => fn () => array_merge((new Ziggy)->toArray(), [
                'location' => $request->url(),
            ]),
        ]);
    }

    protected function navigation(Request $request): ?array
    {
        if (! $request->user()) {
            return null;
        }

        $member = $request->attributes->get('membership') ?? $this->currentMembership($request);

        return [
            'role' => $member?->role,
            'school' => $member?->school?->name,
            'permissions' => Permissions::forMember($member),
        ];
    }

    protected function currentMembership(Request $request): ?SchoolMember
    {
        $memberships = $request->user()->memberships()
            ->with('school')
            ->where('status', 'active')
            ->whereHas('school', fn ($q) => $q->where('status', 'active'))
            ->get();

        $schoolId = $request->session()->get('school_id');

        if ($schoolId) {
            return $memberships->firstWhere('school_id', $schoolId);
        }

        return $memberships->count() === 1 ? $memberships->first() : null;
    }
}
