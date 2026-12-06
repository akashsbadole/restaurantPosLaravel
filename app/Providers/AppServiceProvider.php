<?php

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Services\Billing\FakeGateway;
use App\Services\Billing\PaytmGateway;
use App\Services\Billing\RazorpayGateway;
use App\Support\CurrentRestaurant;
use Illuminate\Support\Facades\View;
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
        View::composer('layouts.admin', function ($view): void {
            if (! request()->routeIs('admin.*')) {
                $view->with('trialBanner', null);

                return;
            }

            $restaurant = rescue(
                fn () => app(CurrentRestaurant::class)->restaurant(),
                null,
                report: false,
            );

            if ($restaurant === null) {
                $view->with('trialBanner', null);

                return;
            }

            $subscription = $restaurant->subscriptions()->latest('id')->first();
            $daysLeft = $subscription?->trialDaysLeft();

            $state = match (true) {
                $subscription?->isTrialing() && $daysLeft !== null && $daysLeft <= 7 => 'active',
                $subscription?->isTrialExpired() === true => 'expired',
                default => null,
            };

            $view->with('trialBanner', $state !== null ? ['state' => $state, 'daysLeft' => $daysLeft] : null);
        });
    }
}
