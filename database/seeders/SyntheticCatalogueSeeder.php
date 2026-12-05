<?php

namespace Database\Seeders;

use App\Models\Gemstone;
use App\Models\MetalGrade;
use App\Models\PricingPolicy;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductCategory;
use App\Models\ProductCollection;
use App\Models\User;
use App\Models\VariantPriceRule;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SyntheticCatalogueSeeder extends Seeder
{
    public function run(InventoryService $inventory): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(SyntheticPricingSeeder::class);
        DB::transaction(function () use ($inventory): void {
            $policy = PricingPolicy::query()->where('code', 'synthetic-local')->where('version', 1)->firstOrFail();
            $stockActor = User::query()->firstOrCreate(
                ['email' => 'catalogue-fixture@jewellery.test'],
                ['name' => 'Catalogue fixture process', 'password' => Hash::make(Str::random(48))],
            );
            $grades = MetalGrade::query()->with('metal')->get()
                ->keyBy(fn (MetalGrade $grade) => $grade->metal->code.'.'.$grade->code);
            $categories = collect();
            foreach (config('storefront.categories') as $slug => $fixture) {
                $index = $categories->count();
                $categories[$slug] = ProductCategory::query()->firstOrCreate(['slug' => $slug], [
                    'label' => $fixture['label'],
                    'description' => $fixture['description'],
                    'image_path' => $fixture['image'] ? 'media/phase-03/'.$fixture['image'].'.webp' : null,
                    'image_alt' => $fixture['alt'],
                    'status' => $fixture['status'] ?? 'active',
                    'parent_id' => isset($fixture['parent']) ? $categories[$fixture['parent']]->id : null,
                    'featured' => $index < 4,
                    'sort_order' => $index,
                ]);
            }
            $collections = collect([
                'Signature' => 'signature', 'Wedding' => 'wedding', 'Everyday' => 'everyday', 'Gifts' => 'gifts',
                'Anniversary' => 'anniversary', 'Festive' => 'festive', 'Sculptural' => 'sculptural', 'Evening' => 'evening',
            ])
                ->mapWithKeys(fn (string $slug, string $label) => [$slug => ProductCollection::query()->firstOrCreate(
                    ['slug' => $slug],
                    ['label' => $label, 'description' => 'A local collection of illustrated jewellery designs.', 'status' => 'active'],
                )]);
            $stone = Gemstone::query()->firstOrCreate(['code' => 'synthetic-quartz'], ['name' => 'Synthetic quartz sample']);

            foreach ($this->fixtures() as $number => $fixture) {
                $category = $categories[$fixture['category']];
                $product = Product::query()->firstOrCreate(['slug' => $fixture['slug']], [
                    'category_id' => $category->id,
                    'code' => sprintf('DEMO-%03d', $number + 1),
                    'title' => $fixture['title'],
                    'description' => $fixture['description'],
                    'type' => $fixture['category'],
                    'status' => match (true) {
                        $number >= 48 => 'archived',
                        $number >= 46 => 'draft',
                        $number >= 44 => 'inactive',
                        default => 'active',
                    },
                    'occasion' => ['Everyday', 'Wedding', 'Gifting', 'Anniversary'][$number % 4],
                    'featured' => $number < 4,
                    'is_synthetic' => true,
                ]);
                if (! $product->is_synthetic || ! str_starts_with($product->code, 'DEMO-')) {
                    continue;
                }

                $product->collections()->syncWithoutDetaching([$collections->values()[$number % 8]->id]);
                $product->media()->firstOrCreate(['path' => 'media/phase-03/'.$fixture['image'].'.webp'], [
                    'small_path' => 'media/phase-03/'.$fixture['image'].'-sm.webp',
                    'alt' => $fixture['alt'],
                    'type' => 'image',
                    'status' => 'active',
                ]);
                $attribute = ProductAttribute::query()->firstOrCreate(
                    ['category_id' => $category->id, 'slug' => 'finish'],
                    ['name' => 'Finish'],
                );
                $product->attributeValues()->firstOrCreate(['product_attribute_id' => $attribute->id], ['value' => 'Polished (sample)']);
                if ($number % 5 === 0) {
                    $product->stones()->firstOrCreate(['gemstone_id' => $stone->id], ['quantity' => 1, 'cut' => 'Oval', 'weight_carat' => '0.7500']);
                }

                foreach ([0, 1] as $index) {
                    $grade = $grades->get($number % 5 === 0 && $number !== 0 ? 'silver.925' : 'gold.22k');
                    $sku = $product->code.'-'.($index + 1);
                    $serialized = $number % 9 === 0;
                    $variant = $product->variants()->firstOrCreate(['sku' => $sku], [
                        'label' => $index === 0 ? 'Classic' : 'Extended',
                        'size' => $fixture['category'] === 'rings' ? ['US 6', 'US 7'][$index] : ['Standard', 'Large'][$index],
                        'metal_grade_id' => $grade?->id,
                        'gross_weight' => (string) (4 + $index + $number % 5),
                        'net_weight' => (string) (3 + $index + $number % 5),
                        'stock_mode' => $serialized ? 'serialized' : 'quantity',
                        'is_active' => true,
                    ]);
                    $rate = ($number + $index) % 2 === 1;
                    VariantPriceRule::query()->firstOrCreate([
                        'variant_id' => $variant->id,
                        'effective_at' => '2026-01-01 00:00:00.000000',
                    ], [
                        'pricing_policy_id' => $policy->id,
                        'mode' => $rate ? 'rate' : 'fixed',
                        'fixed_price' => $rate ? null : (string) (18500 + $number * 273 + $index * 125),
                        'making_percent' => $rate ? '8.5000' : null,
                        'wastage_percent' => $rate ? '1.0000' : '0.0000',
                        'stone_charge' => $rate && $number % 5 === 0 ? '850.00' : '0.00',
                        'other_charge' => $rate ? '120.00' : '0.00',
                    ]);

                    if ($number % 7 !== 6 && $product->status === 'active') {
                        $inventory->adjust(
                            $variant,
                            'catalogue-fixture-v1-'.$sku,
                            'receive',
                            $variant->stock_mode === 'serialized' || $number % 7 === 1 ? 1 : 5,
                            'Initial synthetic catalogue stock',
                            $stockActor,
                            $variant->stock_mode === 'serialized' ? $sku.'-PIECE' : null,
                            $variant->stock_mode === 'serialized' ? 'Synthetic display tray' : null,
                        );
                    }
                }
            }
        });
    }

    private function fixtures(): array
    {
        $original = collect(config('storefront.pieces'))->map(
            fn (array $fixture, string $slug) => ['slug' => $slug] + $fixture,
        )->values()->all();

        $editions = ['Dawn', 'Ember', 'Linen', 'Cove', 'Sable', 'Opal', 'Reed', 'Mist', 'Fawn', 'Ochre', 'Dune', 'Aster'];
        for ($index = 0; $index < 46; $index++) {
            $source = $original[$index % 4];
            $edition = $editions[intdiv($index, 4)];
            $original[] = [
                'slug' => Str::slug($edition.' '.$source['slug']),
                'title' => $edition.' '.$source['title'],
            ] + $source;
        }

        return $original;
    }
}
