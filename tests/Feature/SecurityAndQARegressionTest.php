<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Services\Commerce\CartService;
use App\Services\Commerce\CheckoutQuoteService;
use App\Services\Commerce\OrderCheckoutService;
use App\Services\Commerce\PaymentSandboxService;
use App\Services\Commerce\PaymentWebhookService;
use App\Services\Operations\ReturnAndRefundService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Database\Seeders\SyntheticCatalogueSeeder;
use Database\Seeders\SyntheticCommerceSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SecurityAndQARegressionTest extends TestCase
{
    use DatabaseMigrations;

    public function test_security_headers_sqli_parameterization_and_malicious_upload_rejection(): void
    {
        Storage::fake('local');
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);

        // Security headers emitted on storefront & API responses.
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // SQL injection attempt in catalogue search is parameterized and returns empty results safely.
        $this->getJson('/api/v1/products?q='.urlencode("' OR 1=1 --"))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Disguised PHP upload rejected on admin media & certificate endpoints.
        $admin = $this->staffAdmin();
        $product = Product::query()->firstOrFail();
        $phpUpload = UploadedFile::fake()->createWithContent('shell.php', '<?php echo "pwned"; ?>');

        $this->post('/api/v1/admin/catalogue/media', [
            'product_id' => $product->id,
            'alt' => 'Invalid file',
            'status' => 'inactive',
            'sort_order' => 0,
            'reason' => 'Security test',
            'file' => $phpUpload,
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file');

        $this->post('/api/v1/admin/catalogue/certificates', [
            'product_id' => $product->id,
            'type' => 'lab',
            'label' => 'Invalid cert',
            'reference' => 'BAD-01',
            'reason' => 'Security test',
            'file' => $phpUpload,
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('file');
    }

    public function test_cron_outage_still_enforces_expiry_in_request_and_webhook_paths_and_recovers_cleanly(): void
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
            'idempotency_key' => 'cron-outage-order-0001',
            'customer_email' => $customer->email,
            'customer_phone' => '+91 9820012345',
            'shipping_address' => [
                'recipient_name' => 'Cron Test',
                'phone' => '+91 9820012345',
                'line1' => '10 Marine Drive',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postcode' => '400001',
                'country' => 'IN',
            ],
        ])->assertCreated()->json('data.order_number');

        $attempt = $this->postJson('/api/v1/orders/'.$orderNumber.'/payment-attempts', [
            'idempotency_key' => 'cron-outage-attempt-0001',
        ])->assertCreated()->json('data');

        // Simulate cron outage: advance time 15 minutes WITHOUT running inventory:expire!
        $this->travel(15)->minutes();

        // New payment attempt MUST still fail synchronously despite missed cron run.
        $this->postJson('/api/v1/orders/'.$orderNumber.'/payment-attempts', [
            'idempotency_key' => 'cron-outage-attempt-0002',
        ])->assertStatus(409)->assertJsonPath('reason', 'reservation_expired');

        // Late signed webhook arriving during cron outage enters manual exception queue without committing stock.
        $sandbox = app(PaymentSandboxService::class);
        $latePayload = json_encode([
            'event_id' => 'cron_outage_late_evt_01',
            'event_type' => 'payment.captured',
            'provider_order_id' => $attempt['provider_order_id'],
            'provider_payment_id' => 'cron_outage_pay_01',
            'amount' => $attempt['expected_amount'],
            'currency' => 'INR',
        ], JSON_THROW_ON_ERROR);

        $this->call('POST', '/api/v1/webhooks/payments', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYMENT_SIGNATURE' => $sandbox->signPayload($latePayload),
        ], $latePayload)->assertOk()->assertJsonPath('status', 'exception');

        // When cron recovers, expiry is idempotent and stock never goes negative or over-restored.
        $this->artisan('inventory:expire', ['--limit' => 100])->assertSuccessful();
        $this->artisan('inventory:expire', ['--limit' => 100])->assertSuccessful();
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 1, 'reserved' => 0, 'sold' => 0]);
        $this->assertDatabaseCount('order_captures', 0);
        $this->assertDatabaseHas('payment_exceptions', ['reason_code' => 'late_capture_after_expiry', 'status' => 'open']);
    }

    public function test_mysql_serializes_concurrent_refunds_to_enforce_captured_amount_cap(): void
    {
        $this->assertSame('mysql', DB::getDriverName());
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);

        $customer = User::factory()->create();
        $approver = $this->staffAdmin();
        $variant = ProductVariant::query()->where('sku', 'DEMO-003-1')->firstOrFail();

        $carts = app(CartService::class);
        $cart = $carts->current($customer, null, create: true);
        $carts->addItem($cart, $variant, 1);
        $quote = app(CheckoutQuoteService::class)->create($cart->fresh(), $customer, null, '400001', 'standard_insured');
        $order = app(OrderCheckoutService::class)->placeOrder($cart->fresh(), $quote, [
            'customer_email' => $customer->email,
            'customer_phone' => '+91 9820012345',
            'shipping_address' => [
                'recipient_name' => 'Refund Race',
                'phone' => '+91 9820012345',
                'line1' => '15 MG Road',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postcode' => '400001',
                'country' => 'IN',
            ],
        ], 'refund-race-order-0001', $customer, null)['order'];

        $sandbox = app(PaymentSandboxService::class);
        $attempt = $sandbox->createAttempt($order, 'refund-race-attempt-0001');
        $body = json_encode([
            'event_id' => 'refund_race_evt_01',
            'event_type' => 'payment.captured',
            'provider_order_id' => $attempt->provider_order_id,
            'provider_payment_id' => 'refund_race_pay_01',
            'amount' => $attempt->expected_amount,
            'currency' => 'INR',
        ], JSON_THROW_ON_ERROR);
        app(PaymentWebhookService::class)->handle($body, $sandbox->signPayload($body));

        $order->refresh();
        $seventyFivePercent = (string) BigDecimal::of($order->payable_total)->multipliedBy('0.75')->toScale(2, RoundingMode::HalfUp);

        $worker = new Process([PHP_BINARY, '-r', <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            if (Illuminate\Support\Facades\DB::connection()->getDatabaseName() !== 'jewellery_test') {
                exit(2);
            }
            $order = App\Models\Order::findOrFail((int) $argv[1]);
            $approver = App\Models\User::findOrFail((int) $argv[2]);
            $amount = $argv[3];
            fwrite(STDOUT, "ready\n");
            try {
                $app->make(App\Services\Operations\ReturnAndRefundService::class)
                    ->initiateRefund($order, $amount, 'Concurrent refund B', 'concurrent-refund-key-B-01', $approver);
                exit(3);
            } catch (App\Services\Commerce\CommerceException $error) {
                fwrite(STDOUT, $error->reason.': '.$error->getMessage());
            }
            PHP, (string) $order->id, (string) $approver->id, $seventyFivePercent], base_path(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => config('database.connections.mysql.host'),
            'DB_PORT' => (string) config('database.connections.mysql.port'),
            'DB_DATABASE' => 'jewellery_test',
            'DB_USERNAME' => config('database.connections.mysql.username'),
            'DB_PASSWORD' => config('database.connections.mysql.password'),
        ], timeout: 20);

        $refundService = app(ReturnAndRefundService::class);
        DB::beginTransaction();
        try {
            $refundService->initiateRefund($order, $seventyFivePercent, 'Concurrent refund A', 'concurrent-refund-key-A-01', $approver);
            $worker->start();
            $ready = $worker->waitUntil(fn (string $type, string $output) => $type === Process::OUT && str_contains($output, 'ready'));
            $this->assertTrue($ready, $worker->getErrorOutput());
            usleep(150_000);
            $this->assertTrue($worker->isRunning(), 'Second concurrent refund must wait on MySQL row lock.');
            DB::commit();
            $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
            $this->assertStringContainsString('refund_cap_exceeded', $worker->getOutput());
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if ($worker->isRunning()) {
                $worker->stop();
            }
        }

        $this->assertDatabaseCount('refunds', 1);
        $this->assertDatabaseCount('credit_notes', 1);
    }

    private function staffAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['totp_secret' => 'TEST-ONLY'])->save();
        $role = Role::query()->where('name', 'administrator')->firstOrFail();
        $user->roles()->attach($role);
        $this->actingAs($user)->withSession([
            'identity.version' => $user->auth_version,
            'staff.verified' => [$user->id, $user->auth_version],
        ]);

        return $user;
    }
}
