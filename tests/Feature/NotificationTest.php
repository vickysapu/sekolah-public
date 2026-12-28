<?php

use App\Jobs\SendNotificationEmailJob;
use App\Models\NotificationDeliveryLog;
use App\Models\School;
use App\Models\SchoolNotification;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use App\Support\Tenant;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

it('pengumuman menargetkan role dan sekolah yang tepat, serta mendukung deduplikasi', function () {
    Queue::fake();

    $schoolA = School::factory()->active()->create();
    $schoolB = School::factory()->active()->create();

    $adminA = User::factory()->create();
    $schoolA->members()->create(['user_id' => $adminA->id, 'role' => 'admin']);

    $studentA = User::factory()->create();
    $schoolA->members()->create(['user_id' => $studentA->id, 'role' => 'student', 'nis' => '60001']);

    $teacherA = User::factory()->create();
    $schoolA->members()->create(['user_id' => $teacherA->id, 'role' => 'teacher']);

    $studentB = User::factory()->create();
    $schoolB->members()->create(['user_id' => $studentB->id, 'role' => 'student', 'nis' => '60001']);

    // Target hanya student di schoolA
    $this->actingAs($adminA)->post(route('school.announcements.store'), [
        'target_role' => 'student',
        'priority' => 'high',
        'title' => 'Libur Sekolah',
        'body' => 'Besok libur.',
    ])->assertSessionHasNoErrors();

    expect(SchoolNotification::withoutGlobalScopes()->where('user_id', $studentA->id)->count())->toBe(1);
    expect(SchoolNotification::withoutGlobalScopes()->where('user_id', $teacherA->id)->count())->toBe(0);
    expect(SchoolNotification::withoutGlobalScopes()->where('user_id', $studentB->id)->count())->toBe(0);

    Queue::assertPushed(SendNotificationEmailJob::class, 1);

    // Deduplikasi event berulang
    Tenant::run($schoolA->id, function () use ($studentA) {
        $svc = app(NotificationService::class);
        $svc->send($studentA->id, 'academic', 'Nilai Rilis', 'Cek raport', 'normal', 'grade-release-1');
        $svc->send($studentA->id, 'academic', 'Nilai Rilis', 'Cek raport', 'normal', 'grade-release-1');
    });

    expect(SchoolNotification::withoutGlobalScopes()->where('dedup_key', 'grade-release-1')->count())->toBe(1);
});

it('kegagalan pengiriman email tercatat di log tanpa membatalkan notifikasi in-app', function () {
    $school = School::factory()->active()->create();
    $user = User::factory()->create();
    $school->members()->create(['user_id' => $user->id, 'role' => 'student', 'nis' => '60002']);

    $notif = Tenant::run($school->id, fn () => SchoolNotification::create([
        'user_id' => $user->id,
        'category' => 'system',
        'priority' => 'normal',
        'title' => 'Uji Email',
        'body' => 'Isi pesan',
    ]));

    Mail::shouldReceive('raw')->once()->andThrow(new RuntimeException('SMTP timeout'));

    $job = new SendNotificationEmailJob($school->id, $notif->id);
    try {
        $job->handle();
    } catch (RuntimeException) {
        // Expected
    }

    $log = NotificationDeliveryLog::withoutGlobalScopes()->first();
    expect($log->status)->toBe('failed')->and($log->error_message)->toContain('SMTP timeout');
    expect($notif->fresh())->not->toBeNull();
});
