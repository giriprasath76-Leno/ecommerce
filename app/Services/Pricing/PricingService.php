<?php

namespace App\Services\Pricing;

use App\Models\MakingChargeVersion;
use App\Models\MetalGrade;
use App\Models\MetalRate;
use App\Models\ProductVariant;
use App\Models\VariantPriceRule;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class PricingService
{
    public function calculate(ProductVariant $variant, int $quantity = 1, ?CarbonInterface $at = null): array
    {
        if ($quantity < 1 || $quantity > 1000) {
            throw new InvalidArgumentException('Quantity must be between 1 and 1000.');
        }

        $at = Carbon::parse($at ?? now())->utc();
        $rule = VariantPriceRule::query()->with('policy')->where('variant_id', $variant->getKey())
            ->where('effective_at', '<=', $at->format('Y-m-d H:i:s.u'))->orderByDesc('effective_at')->first();

        if ($rule === null) {
            throw new PriceUnavailable('missing_price_rule');
        }

        $policy = $rule->policy;
        if ((app()->isProduction() && $policy->is_synthetic) || $policy->currency !== 'INR'
            || ! in_array($policy->tax_treatment, ['exclusive', 'inclusive'], true)
            || $this->nonNegative($policy->discount_percent)->isGreaterThan(100)
            || $this->nonNegative($policy->tax_percent)->isGreaterThan(100)
            || $policy->quote_ttl_seconds < 1 || $policy->max_rate_age_seconds < 1) {
            throw new PriceUnavailable('invalid_pricing_policy');
        }

        $rate = null;
        $rateBasis = null;
        $purity = null;
        $rateUsed = null;
        $netWeight = null;
        $chargeableWeight = null;
        $makingVersion = null;
        $makingBasis = null;
        $makingMode = null;
        $wastageMode = null;
        $zero = BigDecimal::zero();
        $metal = $making = $wastage = $stone = $other = $fixed = $zero;

        if ($rule->mode === 'fixed' && $rule->fixed_price !== null) {
            $fixed = $this->nonNegative($rule->fixed_price)->multipliedBy($quantity);
        } elseif ($rule->mode === 'rate') {
            $grade = $variant->metalGrade;
            if ($grade === null || $variant->net_weight === null) {
                throw new PriceUnavailable('missing_metal_or_weight');
            }

            $purity = BigDecimal::of($grade->purity_fraction);
            $netWeight = $this->nonNegative($variant->net_weight);
            if (! $purity->isPositive() || $purity->isGreaterThan(1) || ! $netWeight->isPositive()) {
                throw new PriceUnavailable('invalid_metal_or_weight');
            }

            [$rate, $rateBasis] = $this->resolveRate($grade, $policy->currency, $policy->allow_pure_rate_fallback, $at);
            if ($rate->effective_at->addSeconds($policy->max_rate_age_seconds)->lessThanOrEqualTo($at)) {
                throw new PriceUnavailable('stale_metal_rate');
            }

            $rateUsed = BigDecimal::of($rate->rate_per_gram);
            if (! $rateUsed->isPositive()) {
                throw new PriceUnavailable('invalid_metal_rate');
            }

            if ($rateBasis === 'derived_pure') {
                $rateUsed = $rateUsed->multipliedBy($purity);
            }

            $metal = $netWeight->multipliedBy($rateUsed)->multipliedBy($quantity);
            [$wastage, $wastageMode, $chargeableWeight] = $this->calculateWastage($rule, $netWeight, $rateUsed, $quantity);
            [$makingVersion, $makingBasis] = $this->resolveMaking($variant, $rule, $policy->currency, $at);
            [$making, $makingMode] = $this->calculateMaking($makingVersion ?? $rule, $metal, $netWeight, $quantity);
            $stone = $this->nonNegative($rule->stone_charge)->multipliedBy($quantity);
            $other = $this->nonNegative($rule->other_charge)->multipliedBy($quantity);
        } else {
            throw new PriceUnavailable('invalid_price_rule');
        }

        // Round the displayed components before summing so that the breakdown reconciles exactly.
        $metal = $metal->toScale(2, RoundingMode::HalfUp);
        $wastage = $wastage->toScale(2, RoundingMode::HalfUp);
        $making = $making->toScale(2, RoundingMode::HalfUp);
        $subtotal = $fixed->plus($metal)->plus($wastage)->plus($making)->plus($stone)->plus($other);
        $discount = $this->percentOf($subtotal, $policy->discount_percent)->toScale(2, RoundingMode::HalfUp);
        $discounted = $subtotal->minus($discount);
        $tax = $policy->tax_treatment === 'inclusive'
            ? $discounted->multipliedBy($policy->tax_percent)->dividedBy(BigDecimal::of(100)->plus($policy->tax_percent), 2, RoundingMode::HalfUp)
            : $this->percentOf($discounted, $policy->tax_percent)->toScale(2, RoundingMode::HalfUp);
        $payable = $policy->tax_treatment === 'inclusive' ? $discounted : $discounted->plus($tax);

        if ($subtotal->isGreaterThan('9999999999999999.99') || $payable->isGreaterThan('9999999999999999.99')) {
            throw new PriceUnavailable('amount_out_of_range');
        }

        $expiresAt = $at->copy()->addSeconds($policy->quote_ttl_seconds);
        if ($rate !== null) {
            $staleAt = $rate->effective_at->addSeconds($policy->max_rate_age_seconds);
            if ($staleAt->lessThan($expiresAt)) {
                $expiresAt = $staleAt;
            }
        }

        return [
            'mode' => $rule->mode,
            'quantity' => $quantity,
            'currency' => $policy->currency,
            'variant_price_rule_id' => $rule->getKey(),
            'pricing_policy_id' => $policy->getKey(),
            'metal_rate_id' => $rate?->getKey(),
            'making_charge_version_id' => $makingVersion?->getKey(),
            'making_basis' => $makingBasis,
            'making_mode' => $makingMode,
            'wastage_mode' => $wastageMode,
            'rate_basis' => $rateBasis,
            'source_rate_per_gram' => $rate?->rate_per_gram,
            'applied_rate_per_gram' => $rateUsed === null ? null : (string) $rateUsed,
            'weight_grams' => $netWeight === null ? null : (string) $netWeight,
            'chargeable_weight_grams' => $chargeableWeight === null ? null : (string) $chargeableWeight,
            'purity_fraction' => $purity === null ? null : (string) $purity,
            'fixed_value' => $this->money($fixed),
            'metal_value' => $this->money($metal),
            'wastage_charge' => $this->money($wastage),
            'making_charge' => $this->money($making),
            'stone_charge' => $this->money($stone),
            'other_charge' => $this->money($other),
            'subtotal' => $this->money($subtotal),
            'discount' => $this->money($discount),
            'tax' => $this->money($tax),
            'tax_treatment' => $policy->tax_treatment,
            'payable' => $this->money($payable),
            'issued_at' => $at->toISOString(),
            'expires_at' => $expiresAt->toISOString(),
        ];
    }

    private function resolveRate(MetalGrade $grade, string $currency, bool $allowFallback, CarbonInterface $at): array
    {
        $rates = MetalRate::query()->where('currency', $currency)
            ->where('effective_at', '<=', $at->format('Y-m-d H:i:s.u'))->orderByDesc('effective_at');
        if (app()->isProduction()) {
            $rates->where('is_synthetic', false);
        }
        $direct = (clone $rates)->where('metal_grade_id', $grade->getKey())->first();

        if ($direct !== null) {
            return [$direct, 'direct_grade'];
        }

        if ($allowFallback) {
            $pure = MetalGrade::query()->where('metal_id', $grade->metal_id)->where('purity_fraction', '1.000000')->first();
            if ($pure !== null) {
                $rate = $rates->where('metal_grade_id', $pure->getKey())->first();
                if ($rate !== null) {
                    return [$rate, 'derived_pure'];
                }
            }
        }

        throw new PriceUnavailable('missing_metal_rate');
    }

    private function resolveMaking(ProductVariant $variant, VariantPriceRule $rule, string $currency, CarbonInterface $at): array
    {
        if ($rule->making_fixed !== null || $rule->making_per_gram !== null || $rule->making_percent !== null) {
            return [null, 'variant'];
        }

        $versions = MakingChargeVersion::query()->where('currency', $currency)
            ->where('effective_at', '<=', $at->format('Y-m-d H:i:s.u'))->orderByDesc('effective_at');
        $product = (clone $versions)->where('product_id', $variant->product_id)->first();
        if ($product !== null) {
            return [$product, 'product'];
        }

        $category = $versions->where('category_id', $variant->product->category_id)->first();

        return $category === null ? [null, 'none'] : [$category, 'category'];
    }

    private function calculateMaking(VariantPriceRule|MakingChargeVersion $rule, BigDecimal $metal, BigDecimal $netWeight, int $quantity): array
    {
        return match (true) {
            $rule->making_fixed !== null => [$this->nonNegative($rule->making_fixed)->multipliedBy($quantity), 'fixed'],
            $rule->making_per_gram !== null => [$this->nonNegative($rule->making_per_gram)->multipliedBy($netWeight)->multipliedBy($quantity), 'per_gram'],
            $rule->making_percent !== null => [$this->percentOf($metal, $rule->making_percent), 'percent'],
            default => [BigDecimal::zero(), 'none'],
        };
    }

    private function calculateWastage(VariantPriceRule $rule, BigDecimal $weight, BigDecimal $rate, int $quantity): array
    {
        if ($rule->wastage_fixed !== null) {
            return [$this->nonNegative($rule->wastage_fixed)->multipliedBy($quantity), 'fixed', $weight];
        }

        $extraWeight = $rule->wastage_weight_grams !== null
            ? $this->nonNegative($rule->wastage_weight_grams)
            : $this->percentOf($weight, $rule->wastage_percent);
        $mode = match (true) {
            $rule->wastage_weight_grams !== null => 'weight',
            $extraWeight->isPositive() => 'percent',
            default => 'none',
        };

        return [$extraWeight->multipliedBy($rate)->multipliedBy($quantity), $mode, $weight->plus($extraWeight)];
    }

    private function nonNegative(string $amount): BigDecimal
    {
        $decimal = BigDecimal::of($amount);
        if ($decimal->isNegative()) {
            throw new PriceUnavailable('negative_pricing_value');
        }

        return $decimal;
    }

    private function percentOf(BigDecimal $base, string $percentage): BigDecimal
    {
        $product = $base->multipliedBy($this->nonNegative($percentage));

        return $product->dividedBy(100, $product->getScale() + 2);
    }

    private function money(BigDecimal $amount): string
    {
        return (string) $amount->toScale(2, RoundingMode::HalfUp);
    }
}
