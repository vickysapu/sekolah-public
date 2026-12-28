<?php

namespace App\Services\Billing;

use App\Models\School;
use App\Models\SchoolSubscription;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPlan;
use App\Services\AuditLogger;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function startSubscription(School $school, SubscriptionPlan $plan, string $status = 'trial'): SchoolSubscription
    {
        return DB::transaction(function () use ($school, $plan, $status) {
            $sub = SchoolSubscription::create([
                'school_id' => $school->id,
                'plan_id' => $plan->id,
                'status' => $status,
                'starts_at' => now(),
                'ends_at' => now()->addMonth(),
            ]);

            Tenant::run($school->id, fn () => AuditLogger::record('billing.subscription_started', $sub, ['plan' => $plan->code, 'status' => $status]));

            return $sub;
        });
    }

    public function createInvoice(SchoolSubscription $subscription): SubscriptionInvoice
    {
        $subscription->loadMissing('plan');

        return SubscriptionInvoice::create([
            'school_id' => $subscription->school_id,
            'subscription_id' => $subscription->id,
            'invoice_number' => 'INV-'.$subscription->school_id.'-'.now()->format('YmdHis').'-'.random_int(100, 999),
            'amount_idr' => $subscription->plan->price_idr,
            'status' => 'pending',
        ]);
    }

    public function processPaymentCallback(string $invoiceNumber, string $paymentStatus, ?string $externalRef = null): SubscriptionInvoice
    {
        return DB::transaction(function () use ($invoiceNumber, $paymentStatus, $externalRef) {
            $invoice = SubscriptionInvoice::where('invoice_number', $invoiceNumber)->lockForUpdate()->firstOrFail();

            // Idempotency: jika sudah dibayar atau direfund, jangan proses ulang
            if (in_array($invoice->status, ['paid', 'refunded'], true) && $paymentStatus === 'paid') {
                return $invoice;
            }

            $sub = SchoolSubscription::lockForUpdate()->findOrFail($invoice->subscription_id);

            if ($paymentStatus === 'paid') {
                $invoice->status = 'paid';
                $invoice->external_ref = $externalRef ?? $invoice->external_ref;
                $invoice->paid_at = now();
                $invoice->save();

                $sub->status = 'active';
                $sub->ends_at = now()->addMonth();
                $sub->save();
            } elseif ($paymentStatus === 'failed') {
                $invoice->status = 'failed';
                $invoice->save();

                // Tidak pernah menghapus data sekolah; hanya masuk masa tenggang
                $sub->status = 'grace_period';
                $sub->grace_until = now()->addDays(7);
                $sub->save();
            } elseif ($paymentStatus === 'refunded') {
                if ($invoice->status !== 'paid') {
                    throw ValidationException::withMessages(['status' => 'Hanya invoice berstatus paid yang dapat direfund.']);
                }
                $invoice->status = 'refunded';
                $invoice->save();

                $sub->status = 'cancelled';
                $sub->save();
            }

            Tenant::run($invoice->school_id, fn () => AuditLogger::record('billing.invoice_'.$invoice->status, $invoice, ['amount_idr' => $invoice->amount_idr]));

            return $invoice;
        });
    }
}
