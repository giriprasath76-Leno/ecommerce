<?php

namespace App\Services\Pricing;

use App\Models\PriceQuote;
use App\Models\ProductVariant;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PriceQuoteService
{
    public function __construct(private readonly PricingService $pricing) {}

    public function issue(ProductVariant $variant, int $quantity = 1, ?CarbonInterface $at = null): PriceQuote
    {
        return $this->createSnapshot($variant, $quantity, $at, null);
    }

    public function requireValid(PriceQuote $quote, ?CarbonInterface $at = null): void
    {
        $at ??= now();

        if ($quote->issued_at->isAfter($at) || $quote->expires_at->lessThanOrEqualTo($at)) {
            throw new PriceUnavailable('quote_expired');
        }
    }

    /** Call after the customer explicitly requests a refreshed price. The old snapshot is preserved. */
    public function refresh(PriceQuote $previous, ?CarbonInterface $at = null): PriceQuote
    {
        $variant = ProductVariant::query()->findOrFail($previous->variant_id);

        return $this->createSnapshot($variant, $previous->quantity, $at, $previous);
    }

    private function createSnapshot(ProductVariant $variant, int $quantity, ?CarbonInterface $at, ?PriceQuote $previous): PriceQuote
    {
        if (! $variant->is_active) {
            throw new PriceUnavailable('variant_unavailable');
        }

        $snapshot = $this->pricing->calculate($variant, $quantity, $at);

        return PriceQuote::query()->create([
            'reference' => (string) Str::uuid(),
            'variant_id' => $variant->getKey(),
            'variant_price_rule_id' => $snapshot['variant_price_rule_id'],
            'metal_rate_id' => $snapshot['metal_rate_id'],
            'making_charge_version_id' => $snapshot['making_charge_version_id'],
            'supersedes_id' => $previous?->getKey(),
            'quantity' => $quantity,
            'snapshot' => $snapshot,
            'issued_at' => Carbon::parse($snapshot['issued_at']),
            'expires_at' => Carbon::parse($snapshot['expires_at']),
        ]);
    }
}
