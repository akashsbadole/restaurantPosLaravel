<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Services\Billing\FakeGateway;
use App\Services\Billing\PaytmGateway;
use App\Services\Billing\RazorpayGateway;
use App\Support\CurrentRestaurant;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CurrentRestaurant::class);

        $this->app->bind(PaymentGateway::class, function ($app) {
            $name = (string) $app['config']->get('billing.gateway', 'razorpay');

            return match ($name) {
                'paytm' => $app->make(PaytmGateway::class),
                'fake' => $app->make(FakeGateway::class),
                default => $app->make(RazorpayGateway::class),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
