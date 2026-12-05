<?php

namespace Tests\Feature;

use App\Models\Metal;
use App\Models\MetalGrade;
use App\Models\Permission;
use App\Models\PricingPolicy;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductCertificate;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Models\VariantPriceRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogueAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_category_and_cycles_are_rejected_and_not_audited(): void
    {
        $this->staff();
        $data = ['label' => 'Studio rings', 'slug' => 'studio-rings', 'status' => 'active', 'sort_order' => 0, 'reason' => 'Initial catalogue'];
        $id = $this->postJson('/api/v1/admin/catalogue/categories', $data)->assertCreated()->json('data.id');

        $this->patchJson('/api/v1/admin/catalogue/categories/'.$id, [...$data, 'parent_id' => $id])
            ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->assertDatabaseCount('catalogue_audit_events', 1);
        $this->assertDatabaseHas('catalogue_audit_events', ['resource' => 'categories', 'resource_id' => $id, 'reason' => 'Initial catalogue']);
    }

    public function test_customer_cannot_write_to_catalogue(): void
    {
        $customer = User::factory()->create();
        $this->actingAs($customer)->withSession(['identity.version' => $customer->auth_version])
            ->postJson('/api/v1/admin/catalogue/categories', [])->assertForbidden();
    }

    public function test_images_are_reencoded_and_only_public_while_published(): void
    {
        $this->staff();
        Storage::fake('local');
        $category = ProductCategory::create(['label' => 'Rings', 'slug' => 'rings', 'status' => 'active']);
        $piece = Product::create([
            'category_id' => $category->id, 'title' => 'Studio ring', 'code' => 'ST-RG',
            'slug' => 'studio-ring', 'status' => 'active', 'description' => 'An illustrative item.',
        ]);
        $image = $this->post('/api/v1/admin/catalogue/media', [
            'product_id' => $piece->id, 'alt' => 'A ring on an ivory surface', 'status' => 'active',
            'sort_order' => 1, 'reason' => 'Publish example image', 'file' => UploadedFile::fake()->image('ring.png'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data');
        $this->get($image['path'])->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $piece->update(['status' => 'archived']);
        $this->get($image['path'])->assertNotFound();
    }

    public function test_catalogue_editor_is_denied_publish_archive_rate_inventory_audit_and_certificate_access(): void
    {
        Storage::fake('local');
        $category = ProductCategory::create(['label' => 'Rings', 'slug' => 'rings', 'status' => 'active']);
        $piece = Product::create([
            'category_id' => $category->id, 'title' => 'Draft ring', 'code' => 'DR-RG-01',
            'slug' => 'draft-ring', 'status' => 'draft', 'description' => 'Draft description.',
        ]);
        $certificate = ProductCertificate::create([
            'product_id' => $piece->id, 'type' => 'lab', 'label' => 'Sample report',
            'reference' => 'SYNTH-CERT-01', 'document_path' => 'catalogue-certificates/sample.pdf',
        ]);
        Storage::disk('local')->put('catalogue-certificates/sample.pdf', '%PDF-1.4 fixture');

        $this->staffWithPermissions(['admin.access', 'catalogue.view', 'catalogue.edit']);

        $this->patchJson('/api/v1/admin/catalogue/products/'.$piece->id, [
            'title' => 'Draft ring', 'code' => 'DR-RG-01', 'slug' => 'draft-ring',
            'description' => 'Draft description.', 'category_id' => $category->id,
            'status' => 'active', 'reason' => 'Attempt publish without permission',
        ])->assertForbidden();

        $this->patchJson('/api/v1/admin/catalogue/products/'.$piece->id, [
            'title' => 'Draft ring', 'code' => 'DR-RG-01', 'slug' => 'draft-ring',
            'description' => 'Draft description.', 'category_id' => $category->id,
            'status' => 'archived', 'reason' => 'Attempt archive without permission',
        ])->assertForbidden();

        $this->postJson('/api/v1/admin/catalogue/rates', [
            'metal_grade_id' => 1, 'currency' => 'INR', 'rate_per_gram' => '8000.00',
            'effective_at' => now()->toISOString(), 'source' => 'Unauthorized', 'reason' => 'Blocked',
        ])->assertForbidden();

        $this->postJson('/api/v1/admin/catalogue/inventory', [
            'variant_id' => 1, 'key' => 'unauth-inventory-key-01', 'action' => 'receive',
            'quantity' => 1, 'reason' => 'Blocked',
        ])->assertForbidden();

        $this->getJson('/api/v1/admin/catalogue/audit')->assertForbidden();
        $this->get('/admin/catalogue/certificates/'.$certificate->id)->assertForbidden();
        $this->assertDatabaseCount('catalogue_audit_events', 0);
    }

    public function test_pricing_manager_can_append_rates_preview_price_and_cannot_mutate_rate_history(): void
    {
        $actor = $this->staffWithPermissions(['admin.access', 'pricing.view', 'pricing.edit']);
        $metal = Metal::create(['code' => 'gold-test', 'name' => 'Gold Test']);
        $grade = MetalGrade::create(['metal_id' => $metal->id, 'code' => '22k-test', 'label' => '22K Test', 'purity_fraction' => '0.916700']);
        $category = ProductCategory::create(['label' => 'Bands', 'slug' => 'bands', 'status' => 'active']);
        $product = Product::create([
            'category_id' => $category->id, 'title' => 'Band', 'code' => 'BND-01',
            'slug' => 'band-01', 'status' => 'active', 'description' => 'Synthetic band.',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id, 'metal_grade_id' => $grade->id, 'sku' => 'BND-01-1',
            'label' => 'Classic', 'gross_weight' => '6.0000', 'net_weight' => '5.0000',
            'stock_mode' => 'quantity', 'is_active' => true,
        ]);
        $policy = PricingPolicy::create([
            'code' => 'admin-preview-fixture', 'version' => 1, 'currency' => 'INR',
            'tax_treatment' => 'exclusive', 'tax_percent' => '3.0000', 'discount_percent' => '0.0000',
            'max_rate_age_seconds' => 86400, 'quote_ttl_seconds' => 600, 'allow_pure_rate_fallback' => false,
        ]);
        VariantPriceRule::create([
            'variant_id' => $variant->id, 'pricing_policy_id' => $policy->id, 'mode' => 'rate',
            'making_percent' => '10.0000', 'wastage_percent' => '0.0000', 'stone_charge' => '2000.00',
            'other_charge' => '100.00', 'effective_at' => now()->subMinute(),
        ]);

        $rateId = $this->postJson('/api/v1/admin/catalogue/rates', [
            'metal_grade_id' => $grade->id, 'currency' => 'INR', 'rate_per_gram' => '8000.00',
            'effective_at' => now()->subSeconds(5)->toISOString(), 'source' => 'Synthetic desk', 'reason' => 'Publish test rate',
        ])->assertCreated()->json('data.id');

        $this->patchJson('/api/v1/admin/catalogue/rates/'.$rateId, [
            'metal_grade_id' => $grade->id, 'currency' => 'INR', 'rate_per_gram' => '8100.00',
            'effective_at' => now()->toISOString(), 'source' => 'Attempted edit', 'reason' => 'Append-only must reject',
        ])->assertForbidden();

        $this->postJson('/api/v1/admin/catalogue/price-preview', [
            'variant_id' => $variant->id, 'quantity' => 1,
        ])->assertOk()
            ->assertJsonPath('data.subtotal', '46100.00')
            ->assertJsonPath('data.tax', '1383.00')
            ->assertJsonPath('data.payable', '47483.00');

        $this->assertDatabaseHas('catalogue_audit_events', [
            'user_id' => $actor->id, 'resource' => 'rates', 'resource_id' => $rateId, 'reason' => 'Publish test rate',
        ]);
    }

    public function test_certificate_pdf_upload_and_authorized_download_protect_private_storage(): void
    {
        Storage::fake('local');
        $this->staffWithPermissions(['admin.access', 'catalogue.certificates']);
        $category = ProductCategory::create(['label' => 'Diamonds', 'slug' => 'diamonds-cert', 'status' => 'active']);
        $product = Product::create([
            'category_id' => $category->id, 'title' => 'Solitaire', 'code' => 'SOL-01',
            'slug' => 'solitaire-01', 'status' => 'active', 'description' => 'Synthetic solitaire.',
        ]);

        $certId = $this->post('/api/v1/admin/catalogue/certificates', [
            'product_id' => $product->id, 'type' => 'lab', 'label' => 'Synthetic lab report',
            'reference' => 'SYNTH-LAB-100', 'issuer' => 'Synthetic Lab', 'public_information' => true,
            'reason' => 'Attach test certificate',
            'file' => UploadedFile::fake()->create('report.pdf', 12, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');

        $this->get('/admin/catalogue/certificates/'.$certId)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $customer = User::factory()->create();
        $this->actingAs($customer)->withSession(['identity.version' => $customer->auth_version])
            ->get('/admin/catalogue/certificates/'.$certId)->assertForbidden();
    }

    public function test_inventory_adjustments_and_variant_stock_mode_lock_are_enforced_via_admin_api(): void
    {
        $this->staff();
        $category = ProductCategory::create(['label' => 'Bangles', 'slug' => 'bangles-stock', 'status' => 'active']);
        $product = Product::create([
            'category_id' => $category->id, 'title' => 'Cuff', 'code' => 'CUF-01',
            'slug' => 'cuff-01', 'status' => 'active', 'description' => 'Synthetic cuff.',
        ]);
        $variant = ProductVariant::create([
            'product_id' => $product->id, 'sku' => 'CUF-01-1', 'label' => 'Standard',
            'gross_weight' => '10.0000', 'net_weight' => '9.0000', 'stock_mode' => 'quantity', 'is_active' => true,
        ]);

        $this->postJson('/api/v1/admin/catalogue/inventory', [
            'variant_id' => $variant->id, 'key' => 'admin-receive-fixture-01', 'action' => 'receive',
            'quantity' => 3, 'reason' => 'Initial vault receipt',
        ])->assertCreated();

        $this->postJson('/api/v1/admin/catalogue/inventory', [
            'variant_id' => $variant->id, 'key' => 'admin-negative-fixture-01', 'action' => 'adjust',
            'quantity' => -5, 'reason' => 'Negative stock must fail',
        ])->assertStatus(409);

        $this->patchJson('/api/v1/admin/catalogue/variants/'.$variant->id, [
            'product_id' => $product->id, 'sku' => 'CUF-01-1', 'label' => 'Standard',
            'gross_weight' => '10.0000', 'net_weight' => '9.0000', 'stock_mode' => 'serialized',
            'is_active' => true, 'reason' => 'Attempt mode switch after movement',
        ])->assertUnprocessable()->assertJsonValidationErrors('stock_mode');
    }

    private function staff(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['totp_secret' => 'TEST-ONLY'])->save();
        $role = Role::query()->where('name', 'administrator')->firstOrFail();
        $permission = Permission::firstOrCreate(['name' => 'admin.access']);
        $role->permissions()->syncWithoutDetaching([$permission->id]);
        $user->roles()->attach($role);
        $this->actingAs($user)->withSession([
            'identity.version' => $user->auth_version,
            'staff.verified' => [$user->id, $user->auth_version],
        ]);

        return $user;
    }

    /** @param list<string> $permissions */
    private function staffWithPermissions(array $permissions): User
    {
        $user = User::factory()->create();
        $user->forceFill(['totp_secret' => 'TEST-ONLY'])->save();
        $role = Role::create(['name' => 'role-'.uniqid()]);
        $ids = collect($permissions)->map(fn (string $name) => Permission::firstOrCreate(['name' => $name])->id);
        $role->permissions()->sync($ids);
        $user->roles()->attach($role);
        $this->actingAs($user)->withSession([
            'identity.version' => $user->auth_version,
            'staff.verified' => [$user->id, $user->auth_version],
        ]);

        return $user;
    }
}
