<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        Plan::updateOrCreate(['code' => Plan::SINGLE], [
            'name' => 'Appixen Single',
            'description' => 'All features included for one restaurant. No platform fees, no hidden charges.',
            'price_paise' => 25500,
            'currency' => 'INR',
            'interval' => 'monthly',
            'limits' => ['branches' => 1, 'members' => -1, 'menu_items' => -1],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Plan::query()->where('code', '!=', Plan::SINGLE)->update(['is_active' => false]);
    }
}
