<?php

namespace App\Jobs;

use App\Models\Subscription;
use App\Services\RevenueAllocationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AllocateSubscriptionRevenue implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public readonly Subscription $subscription
    ) {}

    public function handle(RevenueAllocationService $service): void
    {
        Log::info("Allocating revenue for subscription #{$this->subscription->id}");

        if ($this->subscription->status !== 'active') {
            Log::warning("Subscription #{$this->subscription->id} is not active, skipping.");
            return;
        }

        $service->allocate($this->subscription);

        Log::info("Revenue allocated successfully for subscription #{$this->subscription->id}");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Failed to allocate revenue for subscription #{$this->subscription->id}: {$exception->getMessage()}");
    }
}