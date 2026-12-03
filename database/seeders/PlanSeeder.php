<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'code' => Plan::FREE,
                'name' => 'Free',
                'description' => 'Single branch, core POS, community support.',
                'price_paise' => 0,
                'interval' => 'monthly',
                'limits' => ['branches' => 1, 'members' => 3, 'menu_items' => 50],
                'sort_order' => 1,
            ],
            [
                'code' => Plan::PRO,
                'name' => 'Pro',
                'description' => 'Up to 3 branches, inventory, reports, QR menus.',
                'price_paise' => 19900,
                'interval' => 'monthly',
                'limits' => ['branches' => 3, 'members' => 10, 'menu_items' => 500],
                'sort_order' => 2,
            ],
            [
                'code' => Plan::BUSINESS,
                'name' => 'Business',
                'description' => 'Unlimited branches, owner insights, priority support.',
                'price_paise' => 49900,
                'interval' => 'monthly',
                'limits' => ['branches' => -1, 'members' => -1, 'menu_items' => -1],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(['code' => $plan['code']], $plan);
        }
    }
}
