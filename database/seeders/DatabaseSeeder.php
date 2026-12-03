<?php

namespace Database\Seeders;

use App\Enums\RestaurantRole;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        $user = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'is_platform_admin' => true,
        ]);

        $restaurant = Restaurant::create([
            'name' => 'Demo Restaurant',
            'slug' => 'demo-restaurant',
        ]);

        $restaurant->branches()->create([
            'name' => 'Main branch',
            'is_default' => true,
        ]);

        $restaurant->attachMember($user, RestaurantRole::Owner);

        app(BillingService::class)->startTrial($restaurant, (int) config('billing.trial_days'));
    }
}
