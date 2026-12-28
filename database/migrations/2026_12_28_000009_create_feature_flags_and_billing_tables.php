<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key', 80);
            $table->boolean('enabled')->default(false);
            $table->string('description', 255)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['school_id', 'key']);
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100);
            $table->unsignedInteger('price_idr')->default(0);
            $table->unsignedInteger('max_students')->default(100);
            $table->unsignedInteger('storage_mb')->default(1024);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('school_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained('subscription_plans')->restrictOnDelete();
            $table->string('status', 20)->default('trial'); // trial, active, past_due, grace_period, suspended, cancelled, expired
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('grace_until')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
        });

        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_id')->constrained('school_subscriptions')->cascadeOnDelete();
            $table->string('invoice_number', 60)->unique();
            $table->unsignedInteger('amount_idr');
            $table->string('status', 20)->default('pending'); // pending, paid, failed, refunded
            $table->string('external_ref', 120)->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('school_subscriptions');
        Schema::dropIfExists('subscription_plans');
        Schema::dropIfExists('feature_flags');
    }
};
