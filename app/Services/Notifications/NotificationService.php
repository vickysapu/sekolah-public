<?php

namespace App\Services\Notifications;

use App\Jobs\SendNotificationEmailJob;
use App\Models\Announcement;
use App\Models\ClassroomEnrollment;
use App\Models\NotificationPreference;
use App\Models\SchoolMember;
use App\Models\SchoolNotification;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function send(
        int $userId,
        string $category,
        string $title,
        string $body,
        string $priority = 'normal',
        ?string $dedupKey = null
    ): ?SchoolNotification {
        $pref = NotificationPreference::where('user_id', $userId)
            ->where('category', $category)
            ->first();

        $inApp = $pref ? $pref->in_app_enabled : true;
        $email = $pref ? $pref->email_enabled : true;

        if (! $inApp && ! $email) {
            return null;
        }

        if ($dedupKey !== null) {
            $existing = SchoolNotification::where('user_id', $userId)
                ->where('dedup_key', $dedupKey)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $notification = SchoolNotification::create([
            'user_id' => $userId,
            'category' => $category,
            'priority' => $priority,
            'title' => $title,
            'body' => $body,
            'dedup_key' => $dedupKey,
        ]);

        if ($email) {
            SendNotificationEmailJob::dispatch(Tenant::id(), $notification->id);
        }

        return $notification;
    }

    public function publishAnnouncement(array $data, int $userId): Announcement
    {
        return DB::transaction(function () use ($data, $userId) {
            $announcement = Announcement::create([
                'classroom_id' => $data['classroom_id'] ?? null,
                'target_role' => $data['target_role'],
                'priority' => $data['priority'] ?? 'normal',
                'title' => $data['title'],
                'body' => $data['body'],
                'published_at' => now(),
                'created_by' => $userId,
            ]);

            $membersQuery = SchoolMember::where('school_id', Tenant::id())
                ->where('status', 'active');

            if ($announcement->target_role !== 'all') {
                $membersQuery->where('role', $announcement->target_role);
            }

            if ($announcement->classroom_id) {
                $studentIds = ClassroomEnrollment::where('classroom_id', $announcement->classroom_id)
                    ->where('status', 'active')
                    ->pluck('student_member_id')
                    ->all();
                $membersQuery->whereIn('id', $studentIds ?: [-1]);
            }

            $userIds = $membersQuery->pluck('user_id')->unique()->all();

            foreach ($userIds as $targetUserId) {
                $this->send(
                    $targetUserId,
                    'announcement',
                    $announcement->title,
                    $announcement->body,
                    $announcement->priority,
                    'announcement-'.$announcement->id.'-user-'.$targetUserId
                );
            }

            AuditLogger::record('announcement.published', $announcement, [
                'target_role' => $announcement->target_role,
                'recipients' => count($userIds),
            ]);

            return $announcement;
        });
    }
}
