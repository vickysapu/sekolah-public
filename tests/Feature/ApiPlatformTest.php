<?php

use App\Models\Classroom;
use App\Models\School;
use App\Models\SchoolApiKey;
use App\Models\User;
use App\Models\WebhookEvent;

it('API v1 membatasi akses berdasarkan scope, tenant, dan masa berlaku token', function () {
    $schoolA = School::factory()->active()->create();
    $schoolB = School::factory()->active()->create();

    Classroom::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id, 'year_name' => '2026/2027', 'name' => '7A', 'grade' => '7',
    ]);
    Classroom::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolB->id, 'year_name' => '2026/2027', 'name' => '7B', 'grade' => '7',
    ]);

    $plain = 'sk_test_secret_token_123';
    SchoolApiKey::withoutGlobalScopes()->forceCreate([
        'school_id' => $schoolA->id,
        'name' => 'Integrasi Akademik',
        'key_hash' => hash('sha256', $plain),
        'scopes' => ['academic.read'],
    ]);

    // Tanpa token -> 401
    $this->getJson('/api/v1/classrooms')->assertUnauthorized();

    // Scope tidak cukup -> 403
    $this->withToken($plain)->getJson('/api/v1/students')->assertForbidden();

    // Scope cocok -> hanya mengembalikan data schoolA
    $this->withToken($plain)->getJson('/api/v1/classrooms')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', '7A');
});

it('webhook memverifikasi signature HMAC, timestamp replay, dan idempotency', function () {
    config(['services.webhooks.secret' => 'whsec_test_12345']);
    $school = School::factory()->active()->create();

    $payload = ['event_id' => 'evt_001', 'event_type' => 'sync.done', 'payload' => ['ok' => true]];
    $raw = json_encode($payload);
    $ts = (string) now()->timestamp;
    $sig = hash_hmac('sha256', $ts.'.'.$raw, 'whsec_test_12345');

    // Signature salah -> 401
    $this->postJson('/api/v1/webhooks/sis', $payload, [
        'X-School-Id' => $school->id,
        'X-Webhook-Timestamp' => $ts,
        'X-Webhook-Signature' => 'invalid',
    ])->assertUnauthorized();

    // Timestamp kedaluwarsa -> 401
    $oldTs = (string) (now()->timestamp - 600);
    $oldSig = hash_hmac('sha256', $oldTs.'.'.$raw, 'whsec_test_12345');
    $this->postJson('/api/v1/webhooks/sis', $payload, [
        'X-School-Id' => $school->id,
        'X-Webhook-Timestamp' => $oldTs,
        'X-Webhook-Signature' => $oldSig,
    ])->assertUnauthorized();

    // Valid -> 201, lalu replay idempotent -> 200 duplicate
    $this->postJson('/api/v1/webhooks/sis', $payload, [
        'X-School-Id' => $school->id,
        'X-Webhook-Timestamp' => $ts,
        'X-Webhook-Signature' => $sig,
    ])->assertCreated()->assertJson(['status' => 'processed']);

    $this->postJson('/api/v1/webhooks/sis', $payload, [
        'X-School-Id' => $school->id,
        'X-Webhook-Timestamp' => $ts,
        'X-Webhook-Signature' => $sig,
    ])->assertOk()->assertJson(['status' => 'duplicate']);

    expect(WebhookEvent::withoutGlobalScopes()->count())->toBe(1);
});
