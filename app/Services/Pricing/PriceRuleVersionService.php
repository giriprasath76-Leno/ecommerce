<?php

namespace App\Services\Pricing;

use App\Models\MakingChargeVersion;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\VariantPriceRule;
use Brick\Math\BigDecimal;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PriceRuleVersionService
{
    private const MONEY = 'regex:/^\d{1,16}(?:\.\d{1,2})?$/D';

    private const PERCENT = 'regex:/^\d{1,3}(?:\.\d{1,4})?$/D';

    public function publish(ProductVariant $variant, array $input, User $actor): VariantPriceRule
    {
        $values = Validator::make($input, [
            'pricing_policy_id' => ['required', 'integer', 'exists:pricing_policies,id'],
            'mode' => ['required', 'in:fixed,rate'],
            'fixed_price' => ['required_if:mode,fixed', 'prohibited_if:mode,rate', 'nullable', 'string', self::MONEY],
            'stone_charge' => ['prohibited_if:mode,fixed', 'string', self::MONEY],
            'other_charge' => ['prohibited_if:mode,fixed', 'string', self::MONEY],
            'wastage_percent' => ['prohibited_if:mode,fixed', 'string', self::PERCENT, 'numeric', 'max:100'],
            'wastage_fixed' => ['prohibited_if:mode,fixed', 'nullable', 'string', self::MONEY],
            'wastage_weight_grams' => ['prohibited_if:mode,fixed', 'nullable', 'string', 'regex:/^\d{1,8}(?:\.\d{1,4})?$/D'],
            'effective_at' => ['required', 'date'],
        ] + $this->makingRules())->validate();

        if ($values['mode'] === 'fixed' && $this->hasMakingCharge($values)) {
            throw ValidationException::withMessages(['making_fixed' => 'Making charges apply only to rate-based pricing.']);
        }

        $wastageModes = (int) isset($values['wastage_fixed']) + (int) isset($values['wastage_weight_grams'])
            + (int) BigDecimal::of($values['wastage_percent'] ?? '0')->isPositive();
        if ($wastageModes > 1) {
            throw ValidationException::withMessages(['wastage_fixed' => 'Choose one wastage calculation.']);
        }

        $values['effective_at'] = Carbon::parse($values['effective_at'])->utc()->format('Y-m-d H:i:s.u');

        return DB::transaction(function () use ($variant, $actor, $values): VariantPriceRule {
            ProductVariant::query()->lockForUpdate()->findOrFail($variant->getKey());

            if (VariantPriceRule::query()->where('variant_id', $variant->getKey())->where('effective_at', $values['effective_at'])->exists()) {
                throw ValidationException::withMessages(['effective_at' => 'A rule already exists for this variant and effective time.']);
            }

            return VariantPriceRule::query()->create($values + ['variant_id' => $variant->getKey(), 'published_by' => $actor->getKey()]);
        }, attempts: 3);
    }

    public function publishMakingDefault(Product|ProductCategory $scope, array $input, User $actor): MakingChargeVersion
    {
        $values = Validator::make($input, [
            'currency' => ['required', 'in:INR'],
            'effective_at' => ['required', 'date'],
        ] + $this->makingRules())->validate();

        if (! $this->hasMakingCharge($values)) {
            throw ValidationException::withMessages(['making_fixed' => 'Enter a fixed, per-gram or percentage making charge.']);
        }

        $values['effective_at'] = Carbon::parse($values['effective_at'])->utc()->format('Y-m-d H:i:s.u');
        $key = $scope instanceof Product ? 'product_id' : 'category_id';

        return DB::transaction(function () use ($scope, $actor, $key, $values): MakingChargeVersion {
            $scope->newQuery()->lockForUpdate()->findOrFail($scope->getKey());

            if (MakingChargeVersion::query()->where($key, $scope->getKey())->where('currency', $values['currency'])
                ->where('effective_at', $values['effective_at'])->exists()) {
                throw ValidationException::withMessages(['effective_at' => 'A charge already exists for this scope, currency and effective time.']);
            }

            return MakingChargeVersion::query()->create($values + [$key => $scope->getKey(), 'published_by' => $actor->getKey()]);
        }, attempts: 3);
    }

    private function makingRules(): array
    {
        return [
            'making_fixed' => ['nullable', 'string', self::MONEY],
            'making_per_gram' => ['nullable', 'string', self::MONEY],
            'making_percent' => ['nullable', 'string', self::PERCENT, 'numeric', 'max:100'],
        ];
    }

    private function hasMakingCharge(array $values): bool
    {
        return isset($values['making_fixed']) || isset($values['making_per_gram']) || isset($values['making_percent']);
    }
}
