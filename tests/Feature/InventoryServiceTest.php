<?php

namespace Tests\Feature;

use App\Models\InventoryPiece;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\InventoryConflict;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_adjustment_replay_and_conflict_leave_one_audited_stock_receipt(): void
    {
        $variant = $this->variant();
        $manager = User::factory()->create();
        $inventory = app(InventoryService::class);

        $movement = $inventory->adjust($variant, 'stock-receive-fixture-01', 'receive', 2, 'Fixture receipt.', $manager);
        $replayed = $inventory->adjust($variant, 'stock-receive-fixture-01', 'receive', 2, 'Fixture receipt.', $manager);

        $this->assertSame($movement->id, $replayed->id);
        $this->assertSame(0, $movement->before['available']);
        $this->assertSame(2, $movement->after['available']);
        $this->assertSame($manager->id, $movement->actor_id);
        $this->assertDatabaseCount('stock_movements', 1);

        try {
            $inventory->adjust($variant, 'stock-receive-fixture-01', 'receive', 3, 'Fixture receipt.', $manager);
            $this->fail('Reusing an adjustment key with different quantities should conflict.');
        } catch (InventoryConflict $exception) {
            $this->assertStringContainsString('different details', $exception->getMessage());
        }

        try {
            $inventory->adjust($variant, 'stock-decrease-fixture-01', 'adjust', -3, 'Fixture correction.', $manager);
            $this->fail('An adjustment cannot make available stock negative.');
        } catch (InventoryConflict $exception) {
            $this->assertStringContainsString('exceeds available', $exception->getMessage());
        }

        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 2]);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_inactive_variants_and_short_multiline_holds_have_no_partial_effects(): void
    {
        $first = $this->variant('quantity', 'first');
        $second = $this->variant('quantity', 'second');
        $manager = User::factory()->create();
        $inventory = app(InventoryService::class);
        $expiry = now()->addMinutes(5);
        $inventory->adjust($first, 'stock-receive-first-fixture', 'receive', 1, 'Fixture receipt.', $manager);

        try {
            $inventory->reserve('multiline-fixture-first', [$first->id => 1, $second->id => 1], $expiry);
            $this->fail('A short second line should roll back the first allocation.');
        } catch (InventoryConflict $exception) {
            $this->assertStringContainsString('unavailable', $exception->getMessage());
        }

        $first->update(['is_active' => false]);
        try {
            $inventory->reserve('inactive-variant-fixture', [$first->id => 1], $expiry);
            $this->fail('An inactive variant cannot be reserved.');
        } catch (InventoryConflict $exception) {
            $this->assertStringContainsString('unavailable', $exception->getMessage());
        }
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $first->id, 'available' => 1, 'reserved' => 0]);
        $this->assertDatabaseCount('stock_reservations', 0);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_serialized_stock_is_released_allocated_and_sold_exactly_once(): void
    {
        $variant = $this->variant('serialized');
        $manager = User::factory()->create();
        $inventory = app(InventoryService::class);
        $inventory->adjust($variant, 'receive-serialized-fixture', 'receive', 1, 'Fixture receipt.', $manager, 'Fixture-001', 'Test vault');

        $expiry = now()->addMinutes(5);
        $reservation = $inventory->reserve('fixture-reservation-release', [$variant->id => 1], $expiry);
        $replay = $inventory->reserve('fixture-reservation-release', [$variant->id => 1], $expiry);
        $this->assertSame($reservation->id, $replay->id);
        $this->assertDatabaseCount('active_piece_allocations', 1);
        $this->assertSame('reserved', InventoryPiece::firstOrFail()->state);

        $inventory->release('fixture-reservation-release');
        $this->assertSame('released', $inventory->release('fixture-reservation-release')->state);
        $this->assertDatabaseCount('active_piece_allocations', 0);
        $this->assertSame('available', InventoryPiece::firstOrFail()->state);

        $inventory->reserve('fixture-reservation-commit', [$variant->id => 1], $expiry);
        $inventory->commit('fixture-reservation-commit');
        $this->assertSame('committed', $inventory->commit('fixture-reservation-commit')->state);
        $this->assertSame('committed', $inventory->release('fixture-reservation-commit')->state);
        $this->assertDatabaseCount('active_piece_allocations', 0);
        $this->assertDatabaseCount('stock_reservation_pieces', 2);
        $this->assertSame('sold', InventoryPiece::firstOrFail()->state);
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 0, 'reserved' => 0, 'sold' => 1]);
        $this->assertSame(5, StockMovement::count());
    }

    public function test_late_commit_is_rejected_and_bounded_expiry_restores_stock_once(): void
    {
        $this->freezeSecond();
        $variant = $this->variant();
        $manager = User::factory()->create();
        $inventory = app(InventoryService::class);
        $inventory->adjust($variant, 'stock-receipt-expiry-fixture', 'receive', 2, 'Fixture receipt.', $manager);
        $inventory->reserve('reservation-expiry-fixture-01', [$variant->id => 1], now()->addMinute());
        $inventory->reserve('reservation-expiry-fixture-02', [$variant->id => 1], now()->addMinute());
        $this->travel(1)->minutes();

        try {
            $inventory->commit('reservation-expiry-fixture-01');
            $this->fail('A reservation at or beyond expiry cannot be committed.');
        } catch (InventoryConflict $exception) {
            $this->assertStringContainsString('expiry', $exception->getMessage());
        }

        $this->artisan('inventory:expire', ['--limit' => 1])->expectsOutput('Expired 1 stock reservations.')->assertSuccessful();
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 1, 'reserved' => 1, 'sold' => 0]);
        $this->assertSame(1, $inventory->expire());
        $this->assertSame(0, $inventory->expire());
        $this->assertDatabaseHas('inventory_balances', ['variant_id' => $variant->id, 'available' => 2, 'reserved' => 0, 'sold' => 0]);
    }

    private function variant(string $mode = 'quantity', string $suffix = 'default'): ProductVariant
    {
        $category = ProductCategory::create(['label' => 'Fixture', 'slug' => 'fixture-'.$suffix, 'status' => 'active']);
        $product = Product::create([
            'category_id' => $category->id, 'code' => 'fixture-'.$suffix, 'slug' => 'fixture-'.$suffix,
            'title' => 'Fixture', 'description' => 'Synthetic inventory test.', 'status' => 'active',
        ]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'fixture-'.$suffix,
            'label' => 'Fixture variant',
            'stock_mode' => $mode,
            'is_active' => true,
        ]);
    }
}
