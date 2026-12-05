<?php

namespace Database\Seeders;

use App\Models\Coupon;
use App\Models\ServiceablePostcode;
use Illuminate\Database\Seeder;

class SyntheticCommerceSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        $postcodes = [
            ['postcode' => '400001', 'city' => 'Mumbai', 'state' => 'Maharashtra', 'standard_fee' => '0.00', 'insured_fee' => '250.00', 'estimated_days_min' => 2, 'estimated_days_max' => 4, 'max_insured_value' => '500000.00'],
            ['postcode' => '110001', 'city' => 'New Delhi', 'state' => 'Delhi', 'standard_fee' => '0.00', 'insured_fee' => '250.00', 'estimated_days_min' => 2, 'estimated_days_max' => 4, 'max_insured_value' => '500000.00'],
            ['postcode' => '560001', 'city' => 'Bengaluru', 'state' => 'Karnataka', 'standard_fee' => '0.00', 'insured_fee' => '250.00', 'estimated_days_min' => 3, 'estimated_days_max' => 5, 'max_insured_value' => '500000.00'],
            ['postcode' => '600001', 'city' => 'Chennai', 'state' => 'Tamil Nadu', 'standard_fee' => '150.00', 'insured_fee' => '300.00', 'estimated_days_min' => 3, 'estimated_days_max' => 5, 'max_insured_value' => '500000.00'],
            ['postcode' => '500001', 'city' => 'Hyderabad', 'state' => 'Telangana', 'standard_fee' => '150.00', 'insured_fee' => '300.00', 'estimated_days_min' => 3, 'estimated_days_max' => 5, 'max_insured_value' => '500000.00'],
            ['postcode' => '302001', 'city' => 'Jaipur', 'state' => 'Rajasthan', 'standard_fee' => '150.00', 'insured_fee' => '300.00', 'estimated_days_min' => 3, 'estimated_days_max' => 6, 'max_insured_value' => '500000.00'],
        ];

        foreach ($postcodes as $zone) {
            ServiceablePostcode::query()->firstOrCreate(
                ['postcode' => $zone['postcode']],
                $zone + ['is_active' => true],
            );
        }

        Coupon::query()->firstOrCreate(['code' => 'WELCOME5'], [
            'type' => 'percent',
            'value' => '5.0000',
            'min_subtotal' => '10000.00',
            'max_discount' => '5000.00',
            'usage_limit' => 500,
            'is_active' => true,
        ]);

        Coupon::query()->firstOrCreate(['code' => 'FLAT500'], [
            'type' => 'fixed',
            'value' => '500.0000',
            'min_subtotal' => '5000.00',
            'usage_limit' => 500,
            'is_active' => true,
        ]);
    }
}
