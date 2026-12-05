<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('label', 60)->default('Home');
            $table->string('recipient_name', 120);
            $table->string('phone', 24);
            $table->string('line1', 180);
            $table->string('line2', 180)->nullable();
            $table->string('city', 80);
            $table->string('state', 80);
            $table->string('postcode', 16);
            $table->char('country', 2)->default('IN');
            $table->boolean('is_default_shipping')->default(false);
            $table->boolean('is_default_billing')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });

        Schema::create('consent_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('purpose', 40);
            $table->boolean('granted');
            $table->string('notice_version', 32)->default('v1.0-local');
            $table->string('source', 40)->default('account');
            $table->dateTime('created_at', 6);
            $table->index(['user_id', 'purpose', 'id']);
        });

        Schema::create('wishlist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'variant_id']);
        });

        Schema::create('carts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->char('guest_token_hash', 64)->nullable()->unique();
            $table->enum('status', ['active', 'converted', 'merged', 'abandoned'])->default('active');
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('cart_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['cart_id', 'variant_id']);
        });

        Schema::create('serviceable_postcodes', function (Blueprint $table): void {
            $table->id();
            $table->string('postcode', 16)->unique();
            $table->string('city', 80);
            $table->string('state', 80);
            $table->decimal('standard_fee', 18, 2)->default('0.00');
            $table->decimal('insured_fee', 18, 2)->default('250.00');
            $table->unsignedSmallInteger('estimated_days_min')->default(3);
            $table->unsignedSmallInteger('estimated_days_max')->default(5);
            $table->decimal('max_insured_value', 18, 2)->default('500000.00');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64)->unique();
            $table->enum('type', ['percent', 'fixed']);
            $table->decimal('value', 18, 4);
            $table->decimal('min_subtotal', 18, 2)->default('0.00');
            $table->decimal('max_discount', 18, 2)->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('checkout_quotes', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 36)->unique();
            $table->foreignId('cart_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('cart_version');
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->char('guest_token_hash', 64)->nullable();
            $table->enum('state', ['valid', 'accepted', 'expired', 'superseded'])->default('valid');
            $table->char('currency', 3)->default('INR');
            $table->string('postcode', 16);
            $table->string('shipping_method', 32);
            $table->string('coupon_code', 64)->nullable();
            $table->char('input_fingerprint', 64);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('discount_total', 18, 2);
            $table->decimal('shipping_total', 18, 2);
            $table->decimal('tax_total', 18, 2);
            $table->decimal('payable_total', 18, 2);
            $table->json('snapshot');
            $table->dateTime('issued_at', 6);
            $table->dateTime('expires_at', 6);
            $table->dateTime('accepted_at', 6)->nullable();
            $table->timestamps();
            $table->index(['cart_id', 'state', 'id']);
        });

        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('checkout_quote_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('stock_reservation_id')->unique()->constrained('stock_reservations')->restrictOnDelete();
            $table->string('reservation_reference', 128)->unique();
            $table->string('customer_email', 255);
            $table->string('customer_phone', 32);
            $table->enum('status', ['pending_payment', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'])->default('pending_payment');
            $table->enum('payment_status', ['unpaid', 'pending', 'captured', 'failed', 'exception'])->default('unpaid');
            $table->enum('shipment_status', ['pending', 'packed', 'shipped', 'delivered'])->default('pending');
            $table->char('currency', 3)->default('INR');
            $table->string('shipping_method', 32);
            $table->string('coupon_code', 64)->nullable();
            $table->decimal('subtotal', 18, 2);
            $table->decimal('discount_total', 18, 2);
            $table->decimal('shipping_total', 18, 2);
            $table->decimal('tax_total', 18, 2);
            $table->decimal('payable_total', 18, 2);
            $table->json('shipping_address');
            $table->json('billing_address');
            $table->json('pricing_snapshot');
            $table->char('idempotency_key_hash', 64)->unique();
            $table->char('request_digest', 64);
            $table->dateTime('confirmed_at', 6)->nullable();
            $table->dateTime('cancelled_at', 6)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at', 'id']);
            $table->index(['status', 'created_at', 'id']);
        });

        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->string('sku', 64);
            $table->string('product_title', 180);
            $table->string('variant_label', 120);
            $table->string('purity_label', 120)->nullable();
            $table->decimal('gross_weight', 12, 4)->nullable();
            $table->decimal('net_weight', 12, 4)->nullable();
            $table->string('stock_mode', 16);
            $table->unsignedInteger('quantity');
            $table->decimal('line_subtotal', 18, 2);
            $table->decimal('line_discount', 18, 2);
            $table->decimal('line_tax', 18, 2);
            $table->decimal('line_total', 18, 2);
            $table->json('price_snapshot');
            $table->timestamps();
            $table->index(['order_id', 'id']);
        });

        Schema::create('order_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('event_type', 48);
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('reason', 255);
            $table->json('metadata')->nullable();
            $table->dateTime('created_at', 6);
            $table->index(['order_id', 'id']);
        });

        Schema::create('guest_order_access', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->dateTime('expires_at');
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 36)->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('provider', 32);
            $table->string('provider_order_id', 120)->unique();
            $table->string('provider_payment_id', 120)->nullable()->unique();
            $table->decimal('expected_amount', 18, 2);
            $table->decimal('captured_amount', 18, 2)->nullable();
            $table->char('currency', 3)->default('INR');
            $table->enum('status', ['initiated', 'pending', 'captured', 'failed', 'exception'])->default('initiated');
            $table->string('checkout_url', 500);
            $table->char('idempotency_key_hash', 64)->unique();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::create('payment_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 32);
            $table->string('provider_event_id', 120);
            $table->string('event_type', 64);
            $table->foreignId('payment_attempt_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('signature_valid');
            $table->char('payload_digest', 64);
            $table->json('sanitized_payload');
            $table->enum('processing_status', ['received', 'processed', 'duplicate', 'rejected', 'exception']);
            $table->string('error_reason', 255)->nullable();
            $table->dateTime('processed_at', 6)->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_event_id']);
        });

        Schema::create('order_captures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('payment_attempt_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('payment_event_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('captured_amount', 18, 2);
            $table->char('currency', 3);
            $table->dateTime('captured_at', 6);
        });

        Schema::create('payment_exceptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('payment_attempt_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('payment_event_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reason_code', 64);
            $table->string('details', 500);
            $table->enum('status', ['open', 'reconciled', 'resolved'])->default('open');
            $table->timestamps();
            $table->index(['status', 'id']);
        });
    }

    public function down(): void
    {
        foreach ([
            'payment_exceptions',
            'order_captures',
            'payment_events',
            'payment_attempts',
            'guest_order_access',
            'order_events',
            'order_items',
            'orders',
            'checkout_quotes',
            'coupons',
            'serviceable_postcodes',
            'cart_items',
            'carts',
            'wishlist_items',
            'consent_events',
            'customer_addresses',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
