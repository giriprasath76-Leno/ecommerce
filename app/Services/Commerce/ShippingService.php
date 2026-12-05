<?php

namespace App\Services\Commerce;

use App\Models\ServiceablePostcode;
use Brick\Math\BigDecimal;

class ShippingService
{
    /** @return array{postcode: string, city: string, state: string, options: list<array<string, mixed>>} */
    public function options(string $postcode, ?BigDecimal $orderValue = null): array
    {
        $normalized = preg_replace('/\s+/', '', trim($postcode)) ?? '';
        if (! preg_match('/^\d{6}$/', $normalized)) {
            throw new CommerceException('invalid_postcode', 'Enter a valid 6-digit Indian postcode.');
        }

        $zone = ServiceablePostcode::query()
            ->where('postcode', $normalized)
            ->where('is_active', true)
            ->first();

        if ($zone === null) {
            throw new CommerceException(
                'unserviceable_postcode',
                'Postcode '.$normalized.' is currently outside our insured jewellery delivery network.',
                422,
            );
        }

        if ($orderValue !== null && $orderValue->isGreaterThan($zone->max_insured_value)) {
            throw new CommerceException(
                'insured_limit_exceeded',
                'Order value exceeds the insured courier limit for postcode '.$normalized.'.',
                422,
            );
        }

        return [
            'postcode' => $zone->postcode,
            'city' => $zone->city,
            'state' => $zone->state,
            'options' => [
                [
                    'method' => 'insured_express',
                    'label' => 'Insured jewellery courier',
                    'fee' => (string) BigDecimal::of($zone->insured_fee)->toScale(2),
                    'currency' => 'INR',
                    'estimated_days_min' => $zone->estimated_days_min,
                    'estimated_days_max' => $zone->estimated_days_max,
                ],
                [
                    'method' => 'standard_insured',
                    'label' => 'Standard insured delivery',
                    'fee' => (string) BigDecimal::of($zone->standard_fee)->toScale(2),
                    'currency' => 'INR',
                    'estimated_days_min' => $zone->estimated_days_min + 2,
                    'estimated_days_max' => $zone->estimated_days_max + 2,
                ],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function resolveOption(string $postcode, string $method, ?BigDecimal $orderValue = null): array
    {
        $result = $this->options($postcode, $orderValue);
        foreach ($result['options'] as $option) {
            if ($option['method'] === $method) {
                return $option + [
                    'postcode' => $result['postcode'],
                    'city' => $result['city'],
                    'state' => $result['state'],
                ];
            }
        }

        throw new CommerceException('invalid_shipping_method', 'Select a supported insured shipping method.');
    }
}
