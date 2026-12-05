<?php

namespace App\Services\Commerce;

use App\Models\Cart;
use App\Models\CheckoutQuote;
use App\Models\Coupon;
use App\Models\User;
use App\Services\Pricing\PriceUnavailable;
use App\Services\Pricing\PricingService;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutQuoteService
{
    public function __construct(
        private PricingService $pricing,
        private ShippingService $shipping,
    ) {}

    public function create(
        Cart $cart,
        ?User $user,
        ?string $guestTokenHash,
        string $postcode,
        string $shippingMethod = 'insured_express',
        ?string $couponCode = null,
        ?CarbonInterface $at = null,
    ): CheckoutQuote {
        $now = Carbon::parse($at ?? now())->utc();
        $computed = $this->compute($cart, $postcode, $shippingMethod, $couponCode, $now);

        return DB::transaction(function () use ($cart, $user, $guestTokenHash, $computed, $now): CheckoutQuote {
            $lockedCart = Cart::query()->lockForUpdate()->findOrFail($cart->id);
            if ($lockedCart->status !== 'active') {
                throw new CommerceException('cart_inactive', 'Shopping bag is no longer active.', 409);
            }

            CheckoutQuote::query()
                ->where('cart_id', $lockedCart->id)
                ->where('state', 'valid')
                ->update(['state' => 'superseded']);

            return CheckoutQuote::create([
                'public_id' => (string) Str::uuid(),
                'cart_id' => $lockedCart->id,
                'cart_version' => $lockedCart->version,
                'user_id' => $user?->id,
                'guest_token_hash' => $user === null ? $guestTokenHash : null,
                'state' => 'valid',
                'currency' => 'INR',
                'postcode' => $computed['shipping']['postcode'],
                'shipping_method' => $computed['shipping']['method'],
                'coupon_code' => $computed['coupon_code'],
                'input_fingerprint' => $computed['input_fingerprint'],
                'subtotal' => $computed['subtotal'],
                'discount_total' => $computed['discount_total'],
                'shipping_total' => $computed['shipping_total'],
                'tax_total' => $computed['tax_total'],
                'payable_total' => $computed['payable_total'],
                'snapshot' => $computed['snapshot'],
                'issued_at' => $now,
                'expires_at' => $computed['expires_at'],
            ]);
        });
    }

    /** @return array<string, mixed> */
    public function revalidateForAcceptance(CheckoutQuote $quote, Cart $cart, ?CarbonInterface $at = null): array
    {
        $now = Carbon::parse($at ?? now())->utc();
        if ($quote->cart_id !== $cart->id || $quote->cart_version !== $cart->version) {
            throw new CommerceException(
                'cart_changed',
                'Your shopping bag changed after this quote was created. Refresh your quote to review updated totals.',
                409,
            );
        }

        if ($quote->state !== 'valid' || $quote->expires_at->lessThanOrEqualTo($now)) {
            if ($quote->state === 'valid') {
                $quote->state = 'expired';
                $quote->save();
            }

            throw new CommerceException(
                'quote_expired',
                'This price quote has expired. Please review and confirm a refreshed quote before placing your order.',
                409,
                ['quote_id' => $quote->public_id, 'expired_at' => $quote->expires_at->toISOString()],
            );
        }

        $current = $this->compute($cart, $quote->postcode, $quote->shipping_method, $quote->coupon_code, $now);
        $previousRates = collect($quote->snapshot['lines'] ?? [])->pluck('price.metal_rate_id', 'variant_id')->all();
        $currentRates = collect($current['snapshot']['lines'] ?? [])->pluck('price.metal_rate_id', 'variant_id')->all();

        if ($current['payable_total'] !== (string) BigDecimal::of($quote->payable_total)->toScale(2)
            || $previousRates !== $currentRates) {
            $quote->state = 'expired';
            $quote->save();

            throw new CommerceException(
                'price_changed',
                'Metal rates or totals changed since your quote was issued. Please confirm the updated price before proceeding.',
                409,
                [
                    'previous_payable' => (string) BigDecimal::of($quote->payable_total)->toScale(2),
                    'current_payable' => $current['payable_total'],
                ],
            );
        }

        return $current;
    }

    /** @return array<string, mixed> */
    public function compute(
        Cart $cart,
        string $postcode,
        string $shippingMethod,
        ?string $couponCode,
        CarbonInterface $at,
    ): array {
        $cart->load(['items.variant.product', 'items.variant.metalGrade.metal', 'items.variant.inventoryBalance']);
        if ($cart->items->isEmpty()) {
            throw new CommerceException('empty_cart', 'Your shopping bag is empty.');
        }

        $subtotal = BigDecimal::zero();
        $policyDiscount = BigDecimal::zero();
        $lineTaxTotal = BigDecimal::zero();
        $linePayableTotal = BigDecimal::zero();
        $earliestExpiry = Carbon::parse($at)->utc()->addSeconds((int) config('payments.quote_ttl_seconds', 600));
        $lines = [];

        foreach ($cart->items->sortBy('variant_id') as $item) {
            $variant = $item->variant;
            if (! $variant->is_active || ! $variant->product()->published()->exists()) {
                throw new CommerceException('variant_unavailable', $variant->sku.' is no longer available.', 409);
            }
            $available = (int) ($variant->inventoryBalance?->available ?? 0);
            if ($available < $item->quantity) {
                throw new CommerceException('insufficient_stock', 'Insufficient stock for '.$variant->sku.' (available: '.$available.').', 409);
            }

            try {
                $price = $this->pricing->calculate($variant, $item->quantity, $at);
            } catch (PriceUnavailable $error) {
                throw new CommerceException('price_unavailable', 'Live pricing is currently unavailable for '.$variant->sku.' ('.$error->reason.').', 409);
            }

            $lineExpiry = Carbon::parse($price['expires_at'])->utc();
            if ($lineExpiry->lessThan($earliestExpiry)) {
                $earliestExpiry = $lineExpiry;
            }

            $subtotal = $subtotal->plus($price['subtotal']);
            $policyDiscount = $policyDiscount->plus($price['discount']);
            $lineTaxTotal = $lineTaxTotal->plus($price['tax']);
            $linePayableTotal = $linePayableTotal->plus($price['payable']);

            $lines[] = [
                'variant_id' => $variant->id,
                'sku' => $variant->sku,
                'product_title' => $variant->product->title,
                'variant_label' => $variant->label,
                'purity_label' => $variant->metalGrade?->label,
                'gross_weight' => $variant->gross_weight,
                'net_weight' => $variant->net_weight,
                'stock_mode' => $variant->stock_mode,
                'quantity' => $item->quantity,
                'price' => $price,
            ];
        }

        $couponDiscount = BigDecimal::zero();
        $normalizedCoupon = null;
        $couponSnapshot = null;
        $netBeforeCoupon = $subtotal->minus($policyDiscount);

        if ($couponCode !== null && trim($couponCode) !== '') {
            $normalizedCoupon = Str::upper(trim($couponCode));
            $coupon = Coupon::query()->where('code', $normalizedCoupon)->first();
            if ($coupon === null || ! $coupon->is_active
                || ($coupon->starts_at !== null && $coupon->starts_at->greaterThan($at))
                || ($coupon->ends_at !== null && $coupon->ends_at->lessThanOrEqualTo($at))
                || ($coupon->usage_limit !== null && $coupon->usage_count >= $coupon->usage_limit)) {
                throw new CommerceException('invalid_coupon', 'Coupon code '.$normalizedCoupon.' is invalid or expired.', 422);
            }
            if ($netBeforeCoupon->isLessThan($coupon->min_subtotal)) {
                throw new CommerceException(
                    'coupon_minimum_not_met',
                    'Coupon '.$normalizedCoupon.' requires a minimum order subtotal of INR '.$coupon->min_subtotal.'.',
                    422,
                );
            }

            $couponDiscount = $coupon->type === 'percent'
                ? $netBeforeCoupon->multipliedBy($coupon->value)->dividedBy(100, 2, RoundingMode::HalfUp)
                : BigDecimal::of($coupon->value)->toScale(2, RoundingMode::HalfUp);

            if ($coupon->max_discount !== null && $couponDiscount->isGreaterThan($coupon->max_discount)) {
                $couponDiscount = BigDecimal::of($coupon->max_discount)->toScale(2, RoundingMode::HalfUp);
            }
            if ($couponDiscount->isGreaterThan($netBeforeCoupon)) {
                $couponDiscount = $netBeforeCoupon->toScale(2, RoundingMode::HalfUp);
            }

            $couponSnapshot = [
                'id' => $coupon->id,
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => $coupon->value,
                'discount_amount' => (string) $couponDiscount->toScale(2, RoundingMode::HalfUp),
            ];
        }

        // Reconcile exclusive tax adjustment proportionally if an order-level coupon discount was applied.
        $adjustedTax = $lineTaxTotal;
        $hasInclusive = collect($lines)->contains(fn (array $line) => ($line['price']['tax_treatment'] ?? 'exclusive') === 'inclusive');
        if ($couponDiscount->isPositive() && ! $hasInclusive && $netBeforeCoupon->isPositive()) {
            $ratio = $netBeforeCoupon->minus($couponDiscount)->dividedBy($netBeforeCoupon, 8, RoundingMode::HalfUp);
            $adjustedTax = $lineTaxTotal->multipliedBy($ratio)->toScale(2, RoundingMode::HalfUp);
        }

        $discountTotal = $policyDiscount->plus($couponDiscount)->toScale(2, RoundingMode::HalfUp);
        $merchandisePayable = $hasInclusive
            ? $linePayableTotal->minus($couponDiscount)->toScale(2, RoundingMode::HalfUp)
            : $subtotal->minus($discountTotal)->plus($adjustedTax)->toScale(2, RoundingMode::HalfUp);

        if ($merchandisePayable->isNegative()) {
            $merchandisePayable = BigDecimal::zero()->toScale(2);
        }

        $shippingOption = $this->shipping->resolveOption($postcode, $shippingMethod, $merchandisePayable);
        $shippingTotal = BigDecimal::of($shippingOption['fee'])->toScale(2, RoundingMode::HalfUp);
        $payableTotal = $merchandisePayable->plus($shippingTotal)->toScale(2, RoundingMode::HalfUp);

        $fingerprint = hash('sha256', json_encode([
            'cart_id' => $cart->id,
            'cart_version' => $cart->version,
            'postcode' => $shippingOption['postcode'],
            'shipping_method' => $shippingOption['method'],
            'coupon' => $normalizedCoupon,
            'lines' => collect($lines)->map(fn (array $l) => [$l['variant_id'], $l['quantity'], $l['price']['payable'], $l['price']['metal_rate_id']])->values()->all(),
        ], JSON_THROW_ON_ERROR));

        return [
            'subtotal' => (string) $subtotal->toScale(2, RoundingMode::HalfUp),
            'discount_total' => (string) $discountTotal,
            'shipping_total' => (string) $shippingTotal,
            'tax_total' => (string) $adjustedTax->toScale(2, RoundingMode::HalfUp),
            'payable_total' => (string) $payableTotal,
            'coupon_code' => $normalizedCoupon,
            'shipping' => $shippingOption,
            'input_fingerprint' => $fingerprint,
            'expires_at' => $earliestExpiry,
            'snapshot' => [
                'currency' => 'INR',
                'policy_discount' => (string) $policyDiscount->toScale(2, RoundingMode::HalfUp),
                'coupon' => $couponSnapshot,
                'shipping' => $shippingOption,
                'lines' => $lines,
            ],
        ];
    }
}
