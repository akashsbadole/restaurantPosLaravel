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

        // Seed additional roles for testing
        $rolesToSeed = [
            RestaurantRole::Manager,
            RestaurantRole::Cashier,
            RestaurantRole::Waiter,
            RestaurantRole::Kitchen,
        ];

        foreach ($rolesToSeed as $role) {
            $roleUser = User::factory()->create([
                'name' => match ($role) {
                    RestaurantRole::Manager => 'Test Manager',
                    RestaurantRole::Cashier => 'Test Cashier',
                    RestaurantRole::Waiter => 'Test Waiter',
                    RestaurantRole::Kitchen => 'Test Kitchen',
                    default => 'Test User',
                },
                'email_verified_at' => null,
            ]);

            // Set a predictable email for testing consistency
            $roleEmail = match ($role) {
                RestaurantRole::Manager => 'manager',
                RestaurantRole::Cashier => 'cashier',
                RestaurantRole::Waiter => 'waiter',
                RestaurantRole::Kitchen => 'kitchen',
                default => 'test',
            }.'@example.com';
            $roleUser->email = $roleEmail;
            $roleUser->save();

            $restaurant->attachMember($roleUser, $role);
        }

        app(BillingService::class)->startTrial($restaurant, (int) config('billing.trial_days'));
    }
}
