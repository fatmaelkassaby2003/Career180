<?php

namespace Database\Seeders;

use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'شهري',
                'slug' => 'monthly',
                'price' => 99.00,
                'duration_in_days' => 30,
                'platform_fee_percentage' => 20.00,
                'is_active' => true,
            ],
            [
                'name' => 'ربع سنوي',
                'slug' => 'quarterly',
                'price' => 249.00,
                'duration_in_days' => 90,
                'platform_fee_percentage' => 20.00,
                'is_active' => true,
            ],
            [
                'name' => 'سنوي',
                'slug' => 'yearly',
                'price' => 799.00,
                'duration_in_days' => 365,
                'platform_fee_percentage' => 20.00,
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::create($plan);
        }
    }
}