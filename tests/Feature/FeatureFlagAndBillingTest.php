<?php

use App\Models\FeatureFlag;
use App\Models\School;
use App\Models\SubscriptionPlan;
use App\Services\Billing\SubscriptionService;

it('feature flag mendukung override per sekolah dan default global', function () {
    $schoolA = School::factory()->active()->create();
    $schoolB = School::factory()->active()->create();

    FeatureFlag::create(['school_id' => null, 'key' => 'ai_assistant', 'enabled' => false]);
    FeatureFlag::create(['school_id' => $schoolA->id, 'key' => 'ai_assistant', 'enabled' => true]);

    expect(FeatureFlag::isEnabled('ai_assistant', $schoolA->id))->toBeTrue()
        ->and(FeatureFlag::isEnabled('ai_assistant', $schoolB->id))->toBeFalse()
        ->and(FeatureFlag::isEnabled('unknown_flag', $schoolA->id))->toBeFalse();
});

it('billing menangani pembayaran sukses, callback duplikat idempotent, gagal tanpa hapus data, dan refund', function () {
    $school = School::factory()->active()->create();
    $plan = SubscriptionPlan::create(['code' => 'pro', 'name' => 'Paket Pro', 'price_idr' => 250000, 'max_students' => 500, 'storage_mb' => 5120]);

    $svc = app(SubscriptionService::class);
    $sub = $svc->startSubscription($school, $plan);
    $inv = $svc->createInvoice($sub);

    // Gagal -> grace_period, sekolah tetap ada
    $svc->processPaymentCallback($inv->invoice_number, 'failed');
    expect($sub->fresh()->status)->toBe('grace_period')
        ->and($school->fresh())->not->toBeNull();

    // Sukses + callback duplikat (idempotent)
    $svc->processPaymentCallback($inv->invoice_number, 'paid', 'PG-123');
    $svc->processPaymentCallback($inv->invoice_number, 'paid', 'PG-123');
    expect($inv->fresh()->status)->toBe('paid')
        ->and($sub->fresh()->status)->toBe('active');

    // Refund
    $svc->processPaymentCallback($inv->invoice_number, 'refunded');
    expect($inv->fresh()->status)->toBe('refunded')
        ->and($sub->fresh()->status)->toBe('cancelled');
});
