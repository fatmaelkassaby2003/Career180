<?php

namespace App\Providers;

use App\Contracts\PaymentProviderInterface;
use App\Services\MockPaymentProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentProviderInterface::class, MockPaymentProvider::class);
    }

    public function boot(): void
    {
        //
    }
}