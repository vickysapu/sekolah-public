<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\NotificationPreference;
use App\Models\SchoolNotification;
use App\Services\Notifications\NotificationService;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $member = $request->attributes->get('membership');
        $user = $request->user();
        $canAnnounce = Permissions::route($member, 'school.announcements.store');

        $notifications = SchoolNotification::where('user_id', $user->id)
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'category' => $n->category,
                'priority' => $n->priority,
                'title' => $n->title,
                'body' => $n->body,
                'read_at' => $n->read_at?->toDateTimeString(),
                'created_at' => $n->created_at->toDateTimeString(),
            ]);

        $prefs = NotificationPreference::where('user_id', $user->id)
            ->get()
            ->keyBy('category');

        $preferences = collect(SchoolNotification::CATEGORIES)->map(fn ($cat) => [
            'category' => $cat,
            'in_app_enabled' => $prefs->get($cat)?->in_app_enabled ?? true,
            'email_enabled' => $prefs->get($cat)?->email_enabled ?? true,
        ])->values();

        return Inertia::render('School/Notifications/Index', [
            'canAnnounce' => $canAnnounce,
            'notifications' => $notifications,
            'preferences' => $preferences,
            'classrooms' => $canAnnounce ? Classroom::orderByDesc('year_name')->orderBy('name')->get(['id', 'year_name', 'name']) : [],
        ]);
    }

    public function markRead(int $id, Request $request)
    {
        $notif = SchoolNotification::where('user_id', $request->user()->id)->findOrFail($id);
        $notif->read_at = now();
        $notif->save();

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function updatePreference(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(SchoolNotification::CATEGORIES)],
            'in_app_enabled' => ['required', 'boolean'],
            'email_enabled' => ['required', 'boolean'],
        ]);

        NotificationPreference::updateOrCreate(
            ['user_id' => $request->user()->id, 'category' => $data['category']],
            ['in_app_enabled' => $data['in_app_enabled'], 'email_enabled' => $data['email_enabled']]
        );

        return back()->with('status', 'Preferensi notifikasi disimpan.');
    }

    public function storeAnnouncement(Request $request, NotificationService $service)
    {
        $data = $request->validate([
            'classroom_id' => ['nullable', 'integer'],
            'target_role' => ['required', Rule::in(Announcement::TARGET_ROLES)],
            'priority' => ['required', Rule::in(Announcement::PRIORITIES)],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        if (! empty($data['classroom_id'])) {
            Classroom::findOrFail($data['classroom_id']);
        }

        $service->publishAnnouncement($data, $request->user()->id);

        return back()->with('status', 'Pengumuman dikirim.');
    }
}
