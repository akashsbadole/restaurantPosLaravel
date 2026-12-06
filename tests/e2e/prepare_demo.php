<?php

use App\Models\Restaurant;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$restaurant = Restaurant::where('slug', 'demo-restaurant')->firstOrFail();
$restaurant->setSetting('online_ordering_enabled', '1');

echo "online ordering enabled for demo-restaurant\n";
