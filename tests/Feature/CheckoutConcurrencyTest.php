<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Commerce\CartService;
use App\Services\Commerce\CheckoutQuoteService;
use App\Services\Commerce\OrderCheckoutService;
use Database\Seeders\SyntheticCatalogueSeeder;
use Database\Seeders\SyntheticCommerceSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class CheckoutConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_two_customers_racing_for_the_last_serialized_piece_produce_exactly_one_order_and_reservation(): void
    {
        $this->assertSame('mysql', DB::getDriverName());
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);

        $variant = ProductVariant::query()->where('sku', 'DEMO-001-1')->firstOrFail();
        $buyerA = User::factory()->create();
        $buyerB = User::factory()->create();

        $carts = app(CartService::class);
        $quotes = app(CheckoutQuoteService::class);
        $checkout = app(OrderCheckoutService::class);

        $cartA = $carts->current($buyerA, null, create: true);
        $carts->addItem($cartA, $variant, 1);
        $quoteA = $quotes->create($cartA->fresh(), $buyerA, null, '400001', 'insured_express');

        $cartB = $carts->current($buyerB, null, create: true);
        $carts->addItem($cartB, $variant, 1);
        $quoteB = $quotes->create($cartB->fresh(), $buyerB, null, '400001', 'insured_express');

        $address = [
            'recipient_name' => 'Race Buyer',
            'phone' => '+91 9820012345',
            'line1' => '10 Nariman Point',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'postcode' => '400001',
            'country' => 'IN',
        ];

        $worker = new Process([PHP_BINARY, '-r', <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            if (Illuminate\Support\Facades\DB::connection()->getDatabaseName() !== 'jewellery_test') {
                exit(2);
            }
            Illuminate\Support\Facades\DB::connection()->getPdo();
            $cart = App\Models\Cart::findOrFail((int) $argv[1]);
            $quote = App\Models\CheckoutQuote::findOrFail((int) $argv[2]);
            $user = App\Models\User::findOrFail((int) $argv[3]);
            fwrite(STDOUT, "ready\n");
            try {
                $app->make(App\Services\Commerce\OrderCheckoutService::class)->placeOrder(
                    $cart,
                    $quote,
                    [
                        'customer_email' => $user->email,
                        'customer_phone' => '+91 9820099999',
                        'shipping_address' => [
                            'recipient_name' => 'Buyer B',
                            'phone' => '+91 9820099999',
                            'line1' => '22 Nariman Point',
                            'city' => 'Mumbai',
                            'state' => 'Maharashtra',
                            'postcode' => '400001',
                            'country' => 'IN',
                        ],
                    ],
                    'race-checkout-loser-0001',
                    $user,
                    null,
                );
                exit(3);
            } catch (App\Services\Commerce\CommerceException $error) {
                fwrite(STDOUT, $error->reason.': '.$error->getMessage());
            }
            PHP, (string) $cartB->id, (string) $quoteB->id, (string) $buyerB->id], base_path(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => config('database.connections.mysql.host'),
            'DB_PORT' => (string) config('database.connections.mysql.port'),
            'DB_DATABASE' => 'jewellery_test',
            'DB_USERNAME' => config('database.connections.mysql.username'),
            'DB_PASSWORD' => config('database.connections.mysql.password'),
        ], timeout: 20);

        DB::beginTransaction();
        try {
            $winner = $checkout->placeOrder($cartA->fresh(), $quoteA, [
                'customer_email' => $buyerA->email,
                'customer_phone' => '+91 9820012345',
                'shipping_address' => $address,
            ], 'race-checkout-winner-0001', $buyerA, null);

            $worker->start();
            $ready = $worker->waitUntil(fn (string $type, string $output) => $type === Process::OUT && str_contains($output, 'ready'));
            $this->assertTrue($ready, $worker->getErrorOutput());
            usleep(150_000);
            $this->assertTrue($worker->isRunning(), 'Second buyer checkout should wait on the MySQL stock lock.');
            DB::commit();
            $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
            $this->assertMatchesRegularExpression('/(stock_unavailable|insufficient_stock)/', $worker->getOutput());
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if ($worker->isRunning()) {
                $worker->stop();
            }
        }

        $this->assertSame('pending_payment', $winner['order']->fresh()->status);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('stock_reservations', 1);
        $this->assertDatabaseCount('active_piece_allocations', 1);
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 0, 'reserved' => 1]);
    }
}
