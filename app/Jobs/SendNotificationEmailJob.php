<?php

namespace App\Jobs;

use App\Models\NotificationDeliveryLog;
use App\Models\SchoolNotification;
use App\Support\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendNotificationEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public array $backoff = [60, 300];

    public function __construct(
        public int $schoolId,
        public int $notificationId
    ) {}

    public function handle(): void
    {
        Tenant::run($this->schoolId, function () {
            $notification = SchoolNotification::with('user:id,name,email')->find($this->notificationId);
            if (! $notification || ! $notification->user?->email) {
                return;
            }

            $log = NotificationDeliveryLog::firstOrCreate(
                ['school_notification_id' => $notification->id, 'channel' => 'email'],
                ['status' => 'queued', 'attempts' => 0]
            );

            if ($log->status === 'sent') {
                return;
            }

            $log->attempts += 1;

            try {
                Mail::raw($notification->body, function ($message) use ($notification) {
                    $message->to($notification->user->email)
                        ->subject('[SEKOLAH] '.$notification->title);
                });

                $log->status = 'sent';
                $log->error_message = null;
                $log->save();
            } catch (\Throwable $e) {
                $log->status = 'failed';
                $log->error_message = mb_substr($e->getMessage(), 0, 500);
                $log->save();

                throw $e;
            }
        });
    }

    public function failed(\Throwable $exception): void
    {
        Tenant::run($this->schoolId, function () use ($exception) {
            NotificationDeliveryLog::updateOrCreate(
                ['school_notification_id' => $this->notificationId, 'channel' => 'email'],
                ['status' => 'failed', 'error_message' => mb_substr($exception->getMessage(), 0, 500)]
            );
        });
    }
}
