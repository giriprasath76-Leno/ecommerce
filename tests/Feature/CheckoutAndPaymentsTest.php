<?php

namespace Tests\Feature;

use App\Models\MetalGrade;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Commerce\PaymentSandboxService;
use App\Services\Pricing\RateVersionService;
use Database\Seeders\SyntheticCatalogueSeeder;
use Database\Seeders\SyntheticCommerceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private array $address = [
        'recipient_name' => 'Meera Nair',
        'phone' => '+91 9820012345',
        'line1' => '42 Colaba Causeway',
        'city' => 'Mumbai',
        'state' => 'Maharashtra',
        'postcode' => '400001',
        'country' => 'IN',
    ];

    public function test_unserviceable_postcode_and_invalid_coupon_are_rejected_while_valid_quote_succeeds(): void
    {
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);
        $variant = ProductVariant::query()->where('sku', 'DEMO-001-1')->firstOrFail();

        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 1])->assertCreated();

        $this->postJson('/api/v1/shipping/options', ['postcode' => '999999'])
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'unserviceable_postcode');

        $this->postJson('/api/v1/quotes', [
            'postcode' => '400001',
            'shipping_method' => 'insured_express',
            'coupon_code' => 'NO-SUCH-COUPON',
        ])->assertUnprocessable()->assertJsonPath('reason', 'invalid_coupon');

        $this->postJson('/api/v1/quotes', [
            'postcode' => '400001',
            'shipping_method' => 'insured_express',
            'coupon_code' => 'WELCOME5',
        ])->assertCreated()
            ->assertJsonPath('data.currency', 'INR')
            ->assertJsonPath('data.coupon_code', 'WELCOME5')
            ->assertJsonPath('data.shipping_total', '250.00');
    }

    public function test_expired_quote_and_metal_rate_change_require_explicit_reconfirmation(): void
    {
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);
        $rateVariant = ProductVariant::query()->where('sku', 'DEMO-001-2')->firstOrFail();

        $this->postJson('/api/v1/cart/items', ['variant_id' => $rateVariant->id, 'quantity' => 1])->assertCreated();
        $quoteId = $this->postJson('/api/v1/quotes', [
            'postcode' => '400001',
            'shipping_method' => 'insured_express',
        ])->assertCreated()->json('data.quote_id');

        // Force expiry via clock jump.
        $this->travel(11)->minutes();
        $this->postJson('/api/v1/checkout', [
            'quote_id' => $quoteId,
            'idempotency_key' => 'expired-quote-key-0001',
            'customer_email' => 'guest@example.test',
            'customer_phone' => '+91 9820012345',
            'shipping_address' => $this->address,
        ])->assertStatus(409)->assertJsonPath('reason', 'quote_expired');

        // Refresh quote explicitly, then change metal rate before checkout.
        $refreshedQuoteId = $this->postJson('/api/v1/quotes', [
            'postcode' => '400001',
            'shipping_method' => 'insured_express',
        ])->assertCreated()->json('data.quote_id');

        $grade = MetalGrade::query()->where('code', '22k')->firstOrFail();
        app(RateVersionService::class)->publish($grade, [
            'currency' => 'INR',
            'rate_per_gram' => '7950.000000',
            'effective_at' => now()->subSecond()->toISOString(),
            'source' => 'Rate shift test',
        ], User::factory()->create());

        $this->postJson('/api/v1/checkout', [
            'quote_id' => $refreshedQuoteId,
            'idempotency_key' => 'rate-changed-key-0001',
            'customer_email' => 'guest@example.test',
            'customer_phone' => '+91 9820012345',
            'shipping_address' => $this->address,
        ])->assertStatus(409)->assertJsonPath('reason', 'price_changed');

        // Customer confirms a brand new quote at the updated rate.
        $finalQuote = $this->postJson('/api/v1/quotes', [
            'postcode' => '400001',
            'shipping_method' => 'insured_express',
        ])->assertCreated()->json('data');

        $placed = $this->postJson('/api/v1/checkout', [
            'quote_id' => $finalQuote['quote_id'],
            'idempotency_key' => 'reconfirmed-quote-key-0001',
            'customer_email' => 'guest@example.test',
            'customer_phone' => '+91 9820012345',
            'shipping_address' => $this->address,
        ])->assertCreated()->json();

        $this->assertSame($finalQuote['payable_total'], $placed['data']['payable_total']);

        // Subsequent rate updates never mutate the accepted order snapshot.
        app(RateVersionService::class)->publish($grade, [
            'currency' => 'INR',
            'rate_per_gram' => '9100.000000',
            'effective_at' => now()->toISOString(),
            'source' => 'Post-order rate update',
        ], User::factory()->create());

        $order = Order::query()->where('order_number', $placed['data']['order_number'])->firstOrFail();
        $this->assertSame($finalQuote['payable_total'], $order->payable_total);
    }

    public function test_guest_order_authorization_idempotency_cancellation_and_webhook_controls(): void
    {
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);
        $variant = ProductVariant::query()->where('sku', 'DEMO-001-1')->firstOrFail();

        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 1])->assertCreated();
        $quoteId = $this->postJson('/api/v1/quotes', [
            'postcode' => '400001',
            'shipping_method' => 'insured_express',
        ])->assertCreated()->json('data.quote_id');

        $checkoutPayload = [
            'quote_id' => $quoteId,
            'idempotency_key' => 'guest-checkout-key-0001',
            'customer_email' => 'guest-buyer@example.test',
            'customer_phone' => '+91 9820012345',
            'shipping_address' => $this->address,
        ];
        $created = $this->postJson('/api/v1/checkout', $checkoutPayload)->assertCreated()->json();
        $orderNumber = $created['data']['order_number'];
        $guestToken = $created['guest_access_token'];
        $this->assertNotEmpty($guestToken);

        // Idempotent replay returns existing order; mismatched digest conflicts.
        $this->postJson('/api/v1/checkout', $checkoutPayload)->assertOk()->assertJsonPath('replayed', true);
        $this->postJson('/api/v1/checkout', [...$checkoutPayload, 'customer_email' => 'other@example.test'])
            ->assertStatus(409)->assertJsonPath('reason', 'idempotency_conflict');

        // Another customer cannot read this guest order (TM-01).
        $otherCustomer = User::factory()->create();
        $this->actingAs($otherCustomer)->withSession(['identity.version' => $otherCustomer->auth_version])
            ->getJson('/api/v1/orders/'.$orderNumber)->assertForbidden();

        // Create payment attempt using authorized guest token.
        $this->app['auth']->logout();
        $attempt = $this->withHeader('X-Guest-Order-Token', $guestToken)
            ->postJson('/api/v1/orders/'.$orderNumber.'/payment-attempts', [
                'idempotency_key' => 'attempt-key-0001',
            ])->assertCreated()->json('data');

        // Browser redirect alone does NOT confirm payment.
        $this->withHeader('X-Guest-Order-Token', $guestToken)
            ->get('/orders/'.$orderNumber.'/payment-return')->assertRedirect();
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame('pending', $order->payment_status);

        $sandbox = app(PaymentSandboxService::class);
        $validBody = json_encode([
            'event_id' => 'evt_capture_001',
            'event_type' => 'payment.captured',
            'provider_order_id' => $attempt['provider_order_id'],
            'provider_payment_id' => 'pay_sbx_001',
            'amount' => $attempt['expected_amount'],
            'currency' => 'INR',
        ], JSON_THROW_ON_ERROR);

        // Invalid signature rejected with zero mutation.
        $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => 'tampered-signature',
        ], $validBody)->assertStatus(401);
        $this->assertSame('pending_payment', $order->fresh()->status);

        // Wrong amount rejected with payment exception recorded.
        $wrongAmountBody = json_encode([
            'event_id' => 'evt_wrong_amount_001',
            'event_type' => 'payment.captured',
            'provider_order_id' => $attempt['provider_order_id'],
            'provider_payment_id' => 'pay_sbx_bad_amt',
            'amount' => '1.00',
            'currency' => 'INR',
        ], JSON_THROW_ON_ERROR);
        $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $sandbox->signPayload($wrongAmountBody),
        ], $wrongAmountBody)->assertStatus(422);
        $this->assertDatabaseHas('payment_exceptions', ['reason_code' => 'amount_mismatch', 'order_id' => $order->id]);

        // Wrong currency rejected.
        $wrongCurrencyBody = json_encode([
            'event_id' => 'evt_wrong_currency_001',
            'event_type' => 'payment.captured',
            'provider_order_id' => $attempt['provider_order_id'],
            'provider_payment_id' => 'pay_sbx_bad_cur',
            'amount' => $attempt['expected_amount'],
            'currency' => 'USD',
        ], JSON_THROW_ON_ERROR);
        $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $sandbox->signPayload($wrongCurrencyBody),
        ], $wrongCurrencyBody)->assertStatus(422);
        $this->assertDatabaseHas('payment_exceptions', ['reason_code' => 'currency_mismatch', 'order_id' => $order->id]);

        // Valid signed capture confirms order and commits stock ONCE.
        $sig = $sandbox->signPayload($validBody);
        $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $sig,
        ], $validBody)->assertOk()->assertJsonPath('status', 'processed');

        // Replaying same webhook is idempotent.
        $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $sig,
        ], $validBody)->assertOk()->assertJsonPath('status', 'duplicate');

        // Late/out-of-order failure webhook cannot regress captured state.
        $lateFailBody = json_encode([
            'event_id' => 'evt_late_fail_001',
            'event_type' => 'payment.failed',
            'provider_order_id' => $attempt['provider_order_id'],
            'amount' => $attempt['expected_amount'],
            'currency' => 'INR',
        ], JSON_THROW_ON_ERROR);
        $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $sandbox->signPayload($lateFailBody),
        ], $lateFailBody)->assertOk()->assertJsonPath('status', 'ignored');

        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('captured', $order->payment_status);
        $this->assertDatabaseCount('order_captures', 1);
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 0, 'reserved' => 0, 'sold' => 1]);
    }

    public function test_late_payment_after_reservation_expiry_enters_manual_exception_queue_without_committing_stock(): void
    {
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);
        $customer = User::factory()->create();
        $variant = ProductVariant::query()->where('sku', 'DEMO-001-1')->firstOrFail();

        $this->actingAs($customer)->withSession(['identity.version' => $customer->auth_version]);
        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 1])->assertCreated();
        $quoteId = $this->postJson('/api/v1/quotes', [
            'postcode' => '400001',
            'shipping_method' => 'standard_insured',
        ])->assertCreated()->json('data.quote_id');

        $orderNumber = $this->postJson('/api/v1/checkout', [
            'quote_id' => $quoteId,
            'idempotency_key' => 'late-payment-order-key-01',
            'customer_email' => $customer->email,
            'customer_phone' => '+91 9820012345',
            'shipping_address' => $this->address,
        ])->assertCreated()->json('data.order_number');

        $attempt = $this->postJson('/api/v1/orders/'.$orderNumber.'/payment-attempts', [
            'idempotency_key' => 'late-payment-attempt-01',
        ])->assertCreated()->json('data');

        // Reservation expires and stock is restored.
        $this->travel(11)->minutes();
        $this->artisan('inventory:expire', ['--limit' => 100])->assertSuccessful();
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 1, 'reserved' => 0, 'sold' => 0]);

        // Late capture webhook arrives after expiry -> must NOT commit stock or confirm order.
        $lateCapture = json_encode([
            'event_id' => 'evt_late_capture_001',
            'event_type' => 'payment.captured',
            'provider_order_id' => $attempt['provider_order_id'],
            'provider_payment_id' => 'pay_sbx_late_001',
            'amount' => $attempt['expected_amount'],
            'currency' => 'INR',
        ], JSON_THROW_ON_ERROR);

        $sandbox = app(PaymentSandboxService::class);
        $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $sandbox->signPayload($lateCapture),
        ], $lateCapture)->assertOk()->assertJsonPath('status', 'exception');

        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame('exception', $order->payment_status);
        $this->assertDatabaseCount('order_captures', 0);
        $this->assertDatabaseHas('payment_exceptions', ['order_id' => $order->id, 'reason_code' => 'late_capture_after_expiry', 'status' => 'open']);
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 1, 'reserved' => 0, 'sold' => 0]);
    }

    public function test_customer_can_cancel_unpaid_order_and_release_reserved_stock_once(): void
    {
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);
        $customer = User::factory()->create();
        $variant = ProductVariant::query()->where('sku', 'DEMO-001-1')->firstOrFail();

        $this->actingAs($customer)->withSession(['identity.version' => $customer->auth_version]);
        $this->postJson('/api/v1/cart/items', ['variant_id' => $variant->id, 'quantity' => 1])->assertCreated();
        $quoteId = $this->postJson('/api/v1/quotes', [
            'postcode' => '400001',
            'shipping_method' => 'standard_insured',
        ])->assertCreated()->json('data.quote_id');

        $orderNumber = $this->postJson('/api/v1/checkout', [
            'quote_id' => $quoteId,
            'idempotency_key' => 'cancel-order-key-01',
            'customer_email' => $customer->email,
            'customer_phone' => '+91 9820012345',
            'shipping_address' => $this->address,
        ])->assertCreated()->json('data.order_number');

        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 0, 'reserved' => 1]);
        $this->postJson('/api/v1/orders/'.$orderNumber.'/cancel', ['reason' => 'Changed mind'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.reservation_state', 'released');

        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 1, 'reserved' => 0]);
    }
}
