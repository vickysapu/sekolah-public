<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Tenant;
use Inertia\Inertia;

class AuditController extends Controller
{
    public function index()
    {
        $logs = AuditLog::where('school_id', Tenant::id())->latest('id')->paginate(30);

        $users = User::whereIn('id', $logs->pluck('user_id')->filter())->pluck('name', 'id');

        return Inertia::render('School/Audit/Index', [
            'logs' => $logs->through(fn ($l) => [
                'id' => $l->id,
                'action' => $l->action,
                'actor' => $users[$l->user_id] ?? '-',
                'subject' => $l->subject_type ? $l->subject_type.' #'.$l->subject_id : '-',
                'meta' => $l->meta,
                'at' => $l->created_at->toDateTimeString(),
            ]),
        ]);
    }
}