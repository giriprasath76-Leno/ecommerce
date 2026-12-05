<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use Database\Seeders\SyntheticCatalogueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_collections_and_open_a_sample_piece(): void
    {
        $this->withoutVite();
        $this->seed(SyntheticCatalogueSeeder::class);

        $this->get('/collections')
            ->assertOk()
            ->assertSee('Contour Ring')
            ->assertSee('Arc Earrings');

        $this->get('/collections/rings')
            ->assertOk()
            ->assertSee('Contour Ring')
            ->assertDontSee('Arc Earrings');

        $this->get('/pieces/contour-ring')
            ->assertOk()
            ->assertSee('Contour Ring')
            ->assertSee('Estimated net metal weight')
            ->assertSee('Size guide')
            ->assertSee('Design sample shown for browsing');

        $this->assertGuest();
    }

    public function test_listing_search_sort_empty_state_and_unknown_slugs(): void
    {
        $this->withoutVite();
        $this->seed(SyntheticCatalogueSeeder::class);

        $this->get('/collections?q=arc')
            ->assertOk()
            ->assertSee('Arc Earrings')
            ->assertDontSee('Contour Ring');

        $this->get('/collections?q=DEMO-00&sort=title-desc')
            ->assertOk()
            ->assertSeeInOrder(['Trace Necklace', 'Fold Bracelet', 'Contour Ring', 'Arc Earrings']);

        $this->get('/collections?q=does-not-exist')->assertOk()->assertSee('No pieces found');
        $this->get('/collections/does-not-exist')->assertNotFound();
        $this->get('/pieces/does-not-exist')->assertNotFound();
    }

    public function test_combined_facets_price_sorting_and_inactive_parent_exclusion(): void
    {
        $this->withoutVite();
        $this->seed(SyntheticCatalogueSeeder::class);

        $this->getJson('/api/v1/products?category=rings&metal=gold&purity=22k&size=US+6&occasion=Everyday&availability=in-stock&sort=price-asc')
            ->assertOk()
            ->assertJsonPath('data.0.category', 'rings')
            ->assertJsonPath('data.0.in_stock', true);

        $this->getJson('/api/v1/products?min_price=1000&max_price=100000&sort=price-desc')
            ->assertOk()
            ->assertJsonStructure(['data' => [['slug', 'price' => ['amount', 'currency'], 'in_stock']]]);

        $necklaces = ProductCategory::query()->where('slug', 'necklaces')->firstOrFail();
        $necklaces->update(['status' => 'inactive']);
        $this->get('/collections/pendants')->assertNotFound();
        $this->getJson('/api/v1/products/trace-necklace')->assertNotFound();
    }

    public function test_out_of_stock_variant_is_marked_unavailable_on_product_page(): void
    {
        $this->withoutVite();
        $this->seed(SyntheticCatalogueSeeder::class);

        $outOfStock = Product::query()->where('code', 'DEMO-007')->firstOrFail();
        $this->get('/pieces/'.$outOfStock->slug)
            ->assertOk()
            ->assertSee('Out of stock')
            ->assertSee('This variant is currently out of stock and cannot be ordered.');
    }

    public function test_preview_is_protected_and_fixtures_are_absent_from_sitemap(): void
    {
        $this->withoutVite();

        $this->get('/admin/storefront/preview')->assertRedirect('/admin/login');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('/pieces/contour-ring');
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /');
    }

    public function test_public_api_omits_unpublished_products_and_exposes_price_and_availability(): void
    {
        $this->seed(SyntheticCatalogueSeeder::class);

        $draft = Product::query()->where('status', 'draft')->firstOrFail();
        $this->getJson('/api/v1/products/'.$draft->slug)->assertNotFound();
        $this->getJson('/api/v1/products?q=DEMO-001-1&category=rings&availability=in-stock')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'contour-ring')
            ->assertJsonPath('data.0.price.currency', 'INR')
            ->assertJsonPath('data.0.in_stock', true);
        $this->getJson('/api/v1/products/contour-ring/variants')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.sku', 'DEMO-001-1');
        $this->getJson('/api/v1/products/contour-ring/availability')
            ->assertOk()->assertJsonPath('data.0.in_stock', true);
    }
}
