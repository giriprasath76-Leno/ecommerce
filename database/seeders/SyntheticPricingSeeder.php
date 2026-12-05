<?php

namespace Database\Seeders;

use App\Models\Metal;
use App\Models\MetalGrade;
use App\Models\MetalRate;
use App\Models\PricingPolicy;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SyntheticPricingSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $actor = User::query()->firstOrCreate(['email' => 'synthetic-pricing@example.test'], [
            'name' => 'Synthetic pricing seed',
            'password' => Str::random(64),
        ]);
        $gold = Metal::query()->firstOrCreate(['code' => 'gold'], ['name' => 'Gold']);
        $silver = Metal::query()->firstOrCreate(['code' => 'silver'], ['name' => 'Silver']);
        $grades = [
            [$gold, '24k', '24K', '1.000000', '8000.000000'],
            [$gold, '22k', '22K', '0.916667', '7300.000000'],
            [$silver, '999', '999', '0.999000', '82.000000'],
            [$silver, '925', '925', '0.925000', '70.000000'],
        ];

        foreach ($grades as [$metal, $code, $label, $purity, $rate]) {
            $grade = MetalGrade::query()->firstOrCreate(['metal_id' => $metal->getKey(), 'code' => $code], [
                'label' => $label,
                'purity_fraction' => $purity,
            ]);

            MetalRate::query()->firstOrCreate([
                'metal_grade_id' => $grade->getKey(),
                'currency' => 'INR',
                'effective_at' => now()->utc()->startOfDay()->format('Y-m-d H:i:s.u'),
            ], [
                'published_by' => $actor->getKey(),
                'rate_per_gram' => $rate,
                'source' => 'Synthetic local pricing fixture',
                'is_synthetic' => true,
            ]);
        }

        PricingPolicy::query()->firstOrCreate(['code' => 'synthetic-local', 'version' => 1], [
            'currency' => 'INR',
            'tax_treatment' => 'exclusive',
            'tax_percent' => '3.0000',
            'discount_percent' => '0.0000',
            'max_rate_age_seconds' => 604800,
            'quote_ttl_seconds' => 600,
            'allow_pure_rate_fallback' => true,
            'is_synthetic' => true,
        ]);
    }
}
