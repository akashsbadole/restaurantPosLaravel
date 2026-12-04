<?php

namespace Database\Seeders;

use App\Enums\RestaurantRole;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Services\Billing\BillingService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(PlanSeeder::class);

        $owner = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => Hash::make('password'), 'is_platform_admin' => true, 'email_verified_at' => now()]
        );
        $owner->forceFill(['is_platform_admin' => true, 'email_verified_at' => $owner->email_verified_at ?? now()])->save();

        $restaurant = Restaurant::firstOrCreate(
            ['slug' => 'demo-restaurant'],
            ['name' => 'Demo Restaurant']
        );

        $restaurant->branches()->firstOrCreate(['name' => 'Main branch'], ['is_default' => true]);

        $restaurant->attachMember($owner, RestaurantRole::Owner);

        $staff = [];
        $staffRows = [
            [RestaurantRole::Manager, 'manager@example.com', 'Test Manager'],
            [RestaurantRole::Cashier, 'cashier@example.com', 'Test Cashier'],
            [RestaurantRole::Waiter, 'waiter@example.com', 'Test Waiter'],
            [RestaurantRole::Kitchen, 'kitchen@example.com', 'Test Kitchen'],
        ];
        foreach ($staffRows as [$role, $email, $name]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => Hash::make('password'), 'email_verified_at' => now()]
            );
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            $restaurant->attachMember($user, $role);
            $staff[$role->value] = $user;
        }

        $extraWaiters = collect([
            ['Ravi Waiter', 'waiter2@example.com'],
            ['Neha Waiter', 'waiter3@example.com'],
        ])->map(function ($row) use ($restaurant) {
            $user = User::query()->firstOrCreate(['email' => $row[1]], ['name' => $row[0], 'password' => Hash::make('password'), 'email_verified_at' => now()]);
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            $restaurant->attachMember($user, RestaurantRole::Waiter);

            return $user;
        });

        $categories = collect([
            ['Starters', 1],
            ['Main Course', 2],
            ['Beverages', 3],
        ])->map(fn ($c) => MenuCategory::create(['restaurant_id' => $restaurant->id, 'name' => $c[0], 'sort_order' => $c[1], 'is_active' => true]));

        $items = [
            ['Starters', 'Paneer Tikka', 24900],
            ['Starters', 'Veg Soup', 14900],
            ['Main Course', 'Butter Paneer', 29900],
            ['Main Course', 'Dal Tadka', 19900],
            ['Beverages', 'Masala Chai', 4900],
            ['Beverages', 'Fresh Lime Soda', 9900],
        ];
        foreach ($items as $i => [$cat, $name, $price]) {
            MenuItem::firstOrCreate([
                'restaurant_id' => $restaurant->id,
                'name' => $name,
            ], [
                'category_id' => $categories->firstWhere('name', $cat)->id,
                'price_paise' => $price,
                'is_available' => true,
                'is_sold_out' => false,
                'sort_order' => $i + 1,
            ]);
        }

        $waiterIds = collect([$staff['waiter']])->merge($extraWaiters)->pluck('id')->values();
        foreach (['T1', 'T2', 'T3', 'T4', 'T5', 'T6'] as $idx => $name) {
            DiningTable::updateOrCreate([
                'restaurant_id' => $restaurant->id,
                'name' => $name,
            ], [
                'waiter_id' => $waiterIds[$idx % $waiterIds->count()],
                'manager_id' => $staff['manager']->id,
                'is_active' => true,
            ]);
        }

        $allStaff = $restaurant->members()->get();
        foreach (range(0, 6) as $dayOffset) {
            $date = now()->subDays($dayOffset)->toDateString();
            foreach ($allStaff as $index => $member) {
                $status = match (true) {
                    $dayOffset === 2 && $index % 4 === 0 => 'absent',
                    $dayOffset === 1 && $index % 3 === 0 => 'late',
                    $dayOffset === 0 && $index % 5 === 0 => 'half_day',
                    default => 'present',
                };
                StaffAttendance::updateOrCreate([
                    'restaurant_id' => $restaurant->id,
                    'user_id' => $member->id,
                    'attendance_date' => $date,
                ], [
                    'status' => $status,
                    'clock_in' => $status === 'absent' ? null : ($status === 'late' ? '10:15' : '09:30'),
                    'clock_out' => $status === 'absent' ? null : ($status === 'half_day' ? '14:00' : '18:00'),
                    'notes' => $status === 'absent' ? 'Dummy absent record' : null,
                    'marked_by' => $owner->id,
                ]);
            }
        }

        app(BillingService::class)->startTrial($restaurant, (int) config('billing.trial_days'));
    }
}
