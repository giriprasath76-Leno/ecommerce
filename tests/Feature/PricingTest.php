<?php

namespace Tests\Feature;

use App\Models\Metal;
use App\Models\MetalGrade;
use App\Models\MetalRate;
use App\Models\PricingPolicy;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\VariantPriceRule;
use App\Services\Pricing\PriceQuoteService;
use App\Services\Pricing\PriceRuleVersionService;
use App\Services\Pricing\PriceUnavailable;
use App\Services\Pricing\PricingService;
use App\Services\Pricing\RateVersionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

class PricingTest extends TestCase
{
    use RefreshDatabase;

    private Carbon $at;

    private User $actor;

    private MetalGrade $pure;

    private MetalGrade $grade;

    private ProductVariant $variant;

    private ProductCategory $category;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->at = Carbon::parse('2026-12-04T12:00:00Z');
        $this->actor = User::factory()->create();
        $metal = Metal::query()->create(['code' => 'test-gold', 'name' => 'Test Gold']);
        $this->pure = $metal->grades()->create(['code' => 'test-pure', 'label' => 'Pure', 'purity_fraction' => '1']);
        $this->grade = $metal->grades()->create(['code' => 'test-75', 'label' => '75%', 'purity_fraction' => '0.750000']);

        $this->category = ProductCategory::query()->create(['slug' => 'pricing-test', 'label' => 'Pricing', 'status' => 'active']);
        $this->product = Product::query()->create([
            'slug' => 'pricing-test', 'code' => 'TEST-PRICING', 'title' => 'Fixture', 'description' => 'Synthetic',
            'category_id' => $this->category->getKey(), 'status' => 'active',
        ]);
        $this->variant = $this->product->variants()->create([
            'sku' => 'TEST-75', 'label' => 'Fixture SKU', 'net_weight' => '5.0000', 'gross_weight' => '6.0000',
            'metal_grade_id' => $this->grade->getKey(), 'is_active' => true,
        ]);
    }

    public function test_direct_grade_price_applies_charges_discount_and_exclusive_tax_in_decimal_order(): void
    {
        $this->rate($this->pure, '8000.000000');
        $rate = $this->rate($this->grade, '7300.000000');
        $this->rule($this->policy(), [
            'making_percent' => '10.0000', 'wastage_percent' => '2.0000',
            'stone_charge' => '2000.00', 'other_charge' => '100.00',
        ]);

        $value = app(PricingService::class)->calculate($this->variant, 1, $this->at);

        $this->assertSame($rate->getKey(), $value['metal_rate_id']);
        $this->assertSame('direct_grade', $value['rate_basis']);
        $this->assertSame('36500.00', $value['metal_value']);
        $this->assertSame('3650.00', $value['making_charge']);
        $this->assertSame('730.00', $value['wastage_charge']);
        $this->assertSame('42980.00', $value['subtotal']);
        $this->assertSame('2149.00', $value['discount']);
        $this->assertSame('1224.93', $value['tax']);
        $this->assertSame('42055.93', $value['payable']);
    }

    public function test_derived_rate_applies_purity_once_and_making_defaults_follow_scope_precedence(): void
    {
        $rates = app(PricingService::class);
        $publisher = app(PriceRuleVersionService::class);
        $policy = $this->policy();
        $this->rate($this->pure, '8000.000000');
        $this->rule($policy);
        $category = $publisher->publishMakingDefault($this->category, [
            'currency' => 'INR', 'making_percent' => '2.0000', 'effective_at' => $this->at->copy()->subMinute()->toISOString(),
        ], $this->actor);

        $value = $rates->calculate($this->variant, 2, $this->at);
        $this->assertSame('derived_pure', $value['rate_basis']);
        $this->assertSame('60000.00', $value['metal_value']);
        $this->assertSame('1200.00', $value['making_charge']);
        $this->assertSame($category->getKey(), $value['making_charge_version_id']);

        $publisher->publishMakingDefault($this->product, [
            'currency' => 'INR', 'making_fixed' => '10.23', 'effective_at' => $this->at->toISOString(),
        ], $this->actor);
        $value = $rates->calculate($this->variant, 2, $this->at);
        $this->assertSame('20.46', $value['making_charge']);
        $this->assertSame('product', $value['making_basis']);

        $publisher->publish($this->variant, [
            'mode' => 'rate', 'pricing_policy_id' => $policy->getKey(), 'making_fixed' => '13.25',
            'making_percent' => '90.0000', 'effective_at' => $this->at->toISOString(),
        ], $this->actor);
        $value = $rates->calculate($this->variant, 2, $this->at);
        $this->assertSame('26.50', $value['making_charge']);
        $this->assertSame('variant', $value['making_basis']);
    }

    public function test_fixed_price_bypasses_metals_and_carves_inclusive_tax_out_of_the_payable(): void
    {
        $this->variant->update(['metal_grade_id' => null, 'net_weight' => null]);
        $this->rule($this->policy(['tax_treatment' => 'inclusive', 'tax_percent' => '6.0000']), [
            'mode' => 'fixed', 'fixed_price' => '106.00',
        ]);

        $value = app(PricingService::class)->calculate($this->variant, 2, $this->at);

        $this->assertNull($value['metal_rate_id']);
        $this->assertSame('212.00', $value['subtotal']);
        $this->assertSame('10.60', $value['discount']);
        $this->assertSame('11.40', $value['tax']);
        $this->assertSame('201.40', $value['payable']);
    }

    public function test_per_gram_making_uses_net_weight_and_fixed_or_weight_wastage_is_applied_once(): void
    {
        $policy = $this->policy();
        $pricing = app(PricingService::class);
        $publisher = app(PriceRuleVersionService::class);
        $this->rate($this->grade, '7300.000000');
        $this->rule($policy, ['wastage_fixed' => '12.34']);
        $publisher->publishMakingDefault($this->category, [
            'currency' => 'INR', 'making_per_gram' => '2.13', 'effective_at' => $this->at->toISOString(),
        ], $this->actor);

        $fixed = $pricing->calculate($this->variant, 2, $this->at);
        $this->assertSame('per_gram', $fixed['making_mode']);
        $this->assertSame('category', $fixed['making_basis']);
        $this->assertSame('21.30', $fixed['making_charge']);
        $this->assertSame('fixed', $fixed['wastage_mode']);
        $this->assertSame('24.68', $fixed['wastage_charge']);

        $publisher->publish($this->variant, [
            'mode' => 'rate', 'pricing_policy_id' => $policy->getKey(), 'making_per_gram' => '3.75',
            'making_percent' => '90.0000', 'wastage_weight_grams' => '0.1250', 'effective_at' => $this->at->toISOString(),
        ], $this->actor);

        $weighted = $pricing->calculate($this->variant, 2, $this->at);
        $this->assertSame('5.1250', $weighted['chargeable_weight_grams']);
        $this->assertSame('73000.00', $weighted['metal_value']);
        $this->assertSame('weight', $weighted['wastage_mode']);
        $this->assertSame('1825.00', $weighted['wastage_charge']);
        $this->assertSame('37.50', $weighted['making_charge']);
        $this->assertSame('74862.50', $weighted['subtotal']);
    }

    public function test_pricing_version_rejects_conflicting_wastage_modes(): void
    {
        $this->expectException(ValidationException::class);

        $this->rule($this->policy(), ['wastage_fixed' => '12.34', 'wastage_percent' => '1.0000']);
    }

    public function test_expiry_rejects_use_and_refresh_keeps_original_immutable_price_and_rate(): void
    {
        $quotes = app(PriceQuoteService::class);
        $oldRate = $this->rate($this->grade, '7000.000000');
        $this->rule($this->policy(['quote_ttl_seconds' => 30]));

        $old = $quotes->issue($this->variant, 1, $this->at);
        $this->assertSame('35000.00', $old->snapshot['metal_value']);
        $quotes->requireValid($old, $this->at->copy()->addSeconds(29));

        try {
            $quotes->requireValid($old, $this->at->copy()->addSeconds(30));
            $this->fail('An expired quote was accepted.');
        } catch (PriceUnavailable $error) {
            $this->assertSame('quote_expired', $error->reason);
        }

        $this->rate($this->grade, '7100.000000', $this->at->copy()->addSeconds(30));
        $new = $quotes->refresh($old, $this->at->copy()->addSeconds(31));
        $this->assertSame($old->getKey(), $new->supersedes_id);
        $this->assertSame($oldRate->getKey(), $old->fresh()->metal_rate_id);
        $this->assertSame('35000.00', $old->fresh()->snapshot['metal_value']);
        $this->assertSame('35500.00', $new->snapshot['metal_value']);

        $this->expectException(LogicException::class);
        $old->update(['snapshot' => ['payable' => '1.00']]);
    }

    public function test_stale_grade_rate_is_rejected_and_future_rates_are_ineligible(): void
    {
        $this->rule($this->policy(['max_rate_age_seconds' => 120]));
        $this->rate($this->pure, '8000.000000');
        $this->rate($this->grade, '7100.000000', $this->at->copy()->subSeconds(120));
        $this->rate($this->grade, '9000.000000', $this->at->copy()->addSecond());

        try {
            app(PricingService::class)->calculate($this->variant, 1, $this->at);
            $this->fail('A stale rate was accepted.');
        } catch (PriceUnavailable $error) {
            $this->assertSame('stale_metal_rate', $error->reason);
        }
    }

    public function test_missing_grade_rate_fails_when_fallback_is_disabled_and_duplicate_publication_is_rejected(): void
    {
        $this->rule($this->policy(['allow_pure_rate_fallback' => false]));
        $this->rate($this->pure, '8000.000000');

        try {
            app(PricingService::class)->calculate($this->variant, 1, $this->at);
            $this->fail('A missing grade rate was accepted.');
        } catch (PriceUnavailable $error) {
            $this->assertSame('missing_metal_rate', $error->reason);
        }

        $this->expectException(ValidationException::class);
        $this->rate($this->pure, '9000.000000');
    }

    public function test_frs_baseline_46100_illustrative_fixture_reconciles_exactly_and_snapshot_is_unaffected_by_rate_updates(): void
    {
        $quotes = app(PriceQuoteService::class);
        $this->rate($this->grade, '8000.000000');
        $policy = $this->policy([
            'code' => 'frs-baseline-fixture',
            'discount_percent' => '0.0000',
            'tax_percent' => '3.0000',
            'tax_treatment' => 'exclusive',
        ]);
        $this->rule($policy, [
            'making_percent' => '10.0000',
            'wastage_percent' => '0.0000',
            'stone_charge' => '2000.00',
            'other_charge' => '100.00',
        ]);

        $quote = $quotes->issue($this->variant, 1, $this->at);
        $this->assertSame('40000.00', $quote->snapshot['metal_value']);
        $this->assertSame('4000.00', $quote->snapshot['making_charge']);
        $this->assertSame('2000.00', $quote->snapshot['stone_charge']);
        $this->assertSame('100.00', $quote->snapshot['other_charge']);
        $this->assertSame('46100.00', $quote->snapshot['subtotal']);
        $this->assertSame('0.00', $quote->snapshot['discount']);
        $this->assertSame('1383.00', $quote->snapshot['tax']);
        $this->assertSame('47483.00', $quote->snapshot['payable']);

        $this->rate($this->grade, '8500.000000', $this->at->copy()->addMinute());
        $this->assertSame('46100.00', $quote->fresh()->snapshot['subtotal']);
        $this->assertSame('47483.00', $quote->fresh()->snapshot['payable']);
    }

    private function policy(array $overrides = []): PricingPolicy
    {
        return PricingPolicy::query()->create($overrides + [
            'code' => 'pricing-test', 'version' => 1, 'currency' => 'INR', 'tax_treatment' => 'exclusive',
            'tax_percent' => '3.0000', 'discount_percent' => '5.0000', 'max_rate_age_seconds' => 86400,
            'quote_ttl_seconds' => 600, 'allow_pure_rate_fallback' => true,
        ]);
    }

    private function rule(PricingPolicy $policy, array $overrides = []): VariantPriceRule
    {
        return app(PriceRuleVersionService::class)->publish($this->variant, $overrides + [
            'mode' => 'rate', 'pricing_policy_id' => $policy->getKey(),
            'effective_at' => $this->at->copy()->subMinute()->toISOString(),
        ], $this->actor);
    }

    private function rate(MetalGrade $grade, string $value, ?Carbon $effectiveAt = null): MetalRate
    {
        return app(RateVersionService::class)->publish($grade, [
            'currency' => 'INR', 'rate_per_gram' => $value,
            'effective_at' => ($effectiveAt ?? $this->at->copy()->subMinute())->toISOString(),
            'source' => 'Synthetic test rate',
        ], $this->actor);
    }
}
