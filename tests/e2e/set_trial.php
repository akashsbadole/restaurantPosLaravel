<?php

use App\Models\Restaurant;
use App\Models\Subscription;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$days = (int) ($argv[1] ?? 3);

$restaurant = Restaurant::where('slug', 'demo-restaurant')->firstOrFail();
$subscription = $restaurant->subscriptions()->latest('id')->firstOrFail();

$subscription->forceFill([
    'status' => Subscription::STATUS_TRIALING,
    'trial_ends_at' => now()->addDays($days),
    'current_period_ends_at' => now()->addDays($days),
])->save();

echo "trial set to {$days}d for demo-restaurant\n";
