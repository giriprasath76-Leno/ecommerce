<?php

namespace Tests\Feature;

use App\Models\ConsentEvent;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Commerce\CartService;
use Database\Seeders\SyntheticCatalogueSeeder;
use Database\Seeders\SyntheticCommerceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class CommerceAccountAndCartTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_addresses_enforce_strict_cross_owner_denial(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->withSession(['identity.version' => $owner->auth_version]);
        $addressId = $this->postJson('/api/v1/account/addresses', [
            'label' => 'Home',
            'recipient_name' => 'Asha Rao',
            'phone' => '+91 9876543210',
            'line1' => '14 Marine Drive',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'postcode' => '400001',
            'is_default_shipping' => true,
        ])->assertCreated()->json('data.id');

        $this->actingAs($other)->withSession(['identity.version' => $other->auth_version]);
        $this->patchJson('/api/v1/account/addresses/'.$addressId, [
            'recipient_name' => 'Attacker',
            'phone' => '+91 9000000000',
            'line1' => 'Tampered',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'postcode' => '400001',
        ])->assertForbidden();
        $this->deleteJson('/api/v1/account/addresses/'.$addressId)->assertForbidden();
        $this->assertDatabaseHas('customer_addresses', ['id' => $addressId, 'recipient_name' => 'Asha Rao']);
    }

    public function test_wishlist_deduplicates_and_consent_events_are_append_only(): void
    {
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);
        $customer = User::factory()->create();
        $variant = ProductVariant::query()->where('sku', 'DEMO-001-1')->firstOrFail();

        $this->actingAs($customer)->withSession(['identity.version' => $customer->auth_version]);
        $this->postJson('/api/v1/wishlist', ['variant_id' => $variant->id])->assertCreated();
        $this->postJson('/api/v1/wishlist', ['variant_id' => $variant->id])->assertCreated();
        $this->assertDatabaseCount('wishlist_items', 1);

        $this->deleteJson('/api/v1/wishlist/'.$variant->id)->assertOk();
        $this->assertDatabaseCount('wishlist_items', 0);

        $eventId = $this->postJson('/api/v1/account/consents', [
            'purpose' => 'marketing_email',
            'granted' => true,
        ])->assertCreated()->json('data.id');

        $this->expectException(LogicException::class);
        ConsentEvent::query()->findOrFail($eventId)->update(['granted' => false]);
    }

    public function test_guest_cart_merges_into_customer_cart_on_login_and_rejects_out_of_stock_add(): void
    {
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);
        $customer = User::factory()->create(['password' => 'CorrectHorse123!']);
        $inStock = ProductVariant::query()->where('sku', 'DEMO-003-1')->firstOrFail();
        $outOfStock = ProductVariant::query()->where('sku', 'DEMO-007-1')->firstOrFail();

        // Guest adds valid item and cannot add out-of-stock item.
        $this->postJson('/api/v1/cart/items', ['variant_id' => $outOfStock->id, 'quantity' => 1])
            ->assertStatus(409)
            ->assertJsonPath('reason', 'out_of_stock');

        $this->postJson('/api/v1/cart/items', ['variant_id' => $inStock->id, 'quantity' => 2])
            ->assertCreated()
            ->assertJsonPath('data.item_count', 2);

        // Pre-populate customer's existing active cart with 1 unit of the same SKU.
        $carts = app(CartService::class);
        $userCart = $carts->current($customer, null, create: true);
        $carts->addItem($userCart, $inStock, 1);

        // Login merges guest cart (2) into customer cart (1) => 3 units total.
        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'CorrectHorse123!',
        ])->assertRedirect('/account');

        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.item_count', 3);

        $this->assertDatabaseHas('carts', ['status' => 'merged']);
    }
}
