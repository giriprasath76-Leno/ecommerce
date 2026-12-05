<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class InventoryConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_mysql_serializes_two_buyers_for_the_last_piece(): void
    {
        $this->assertSame('mysql', DB::getDriverName());
        $category = ProductCategory::create(['label' => 'Race fixture', 'slug' => 'race-fixture', 'status' => 'active']);
        $product = Product::create([
            'category_id' => $category->id, 'code' => 'race-fixture', 'slug' => 'race-fixture',
            'title' => 'Race fixture', 'description' => 'Synthetic competition for the last piece.', 'status' => 'active',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id, 'sku' => 'race-fixture', 'label' => 'Race fixture',
            'stock_mode' => 'serialized', 'is_active' => true,
        ]);
        $inventory = app(InventoryService::class);
        $inventory->adjust($variant, 'race-receive-fixture-01', 'receive', 1, 'Fixture receipt.', User::factory()->create(), 'RACE-01', 'Test vault');

        $worker = new Process([PHP_BINARY, '-r', <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            if (Illuminate\Support\Facades\DB::connection()->getDatabaseName() !== 'jewellery_test') {
                exit(2);
            }
            Illuminate\Support\Facades\DB::connection()->getPdo();
            fwrite(STDOUT, "ready\n");
            try {
                $app->make(App\Services\InventoryService::class)
                    ->reserve('race-reservation-fixture-loser', [(int) $argv[1] => 1], now()->addMinutes(5));
                exit(3);
            } catch (App\Services\InventoryConflict $error) {
                fwrite(STDOUT, $error->getMessage());
            }
            PHP, (string) $variant->id], base_path(), [
            'APP_ENV' => 'testing',
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => config('database.connections.mysql.host'),
            'DB_PORT' => (string) config('database.connections.mysql.port'),
            'DB_DATABASE' => 'jewellery_test',
            'DB_USERNAME' => config('database.connections.mysql.username'),
            'DB_PASSWORD' => config('database.connections.mysql.password'),
        ], timeout: 15);

        DB::beginTransaction();
        try {
            $winner = $inventory->reserve('race-reservation-fixture-winner', [$variant->id => 1], now()->addMinutes(5));
            $worker->start();
            $ready = $worker->waitUntil(fn (string $type, string $output) => $type === Process::OUT && str_contains($output, 'ready'));
            $this->assertTrue($ready, $worker->getErrorOutput());
            usleep(150_000);
            $this->assertTrue($worker->isRunning(), 'The second connection should wait while the first holds the stock lock.');
            DB::commit();
            $this->assertSame(0, $worker->wait(), $worker->getErrorOutput());
            $this->assertStringContainsString('unavailable', $worker->getOutput());
        } finally {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if ($worker->isRunning()) {
                $worker->stop();
            }
        }

        $this->assertSame('active', $winner->fresh()->state);
        $this->assertDatabaseCount('stock_reservations', 1);
        $this->assertDatabaseCount('active_piece_allocations', 1);
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 0, 'reserved' => 1]);
    }
}
