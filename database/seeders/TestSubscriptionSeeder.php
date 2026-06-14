<?php

namespace Database\Seeders;

use App\Models\Subscription;
use App\Jobs\AllocateSubscriptionRevenue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TestSubscriptionSeeder extends Seeder
{
    public function run(): void
    {
        $subscription = Subscription::create([
            'user_id' => 4,
            'subscription_plan_id' => 1,
            'amount_paid' => 99.00,
            'status' => 'active',
            'starts_at' => now(),
            'ends_at' => now()->addDays(30),
            'idempotency_key' => 'sub_' . Str::random(16),
        ]);

        $subscription->courses()->attach([1, 2, 3]);

        AllocateSubscriptionRevenue::dispatchSync($subscription);

        $this->command->info('Done! Subscription created and revenue allocated.');
    }
}