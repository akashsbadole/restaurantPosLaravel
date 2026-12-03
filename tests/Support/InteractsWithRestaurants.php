<?php

namespace Tests\Support;

use App\Enums\RestaurantRole;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\PlanSeeder;

trait InteractsWithRestaurants
{
    protected function seedPlans(): void
    {
        $this->seed(PlanSeeder::class);
    }

    /**
     * @return array{0: User, 1: Restaurant}
     */
    protected function createOwnerWithRestaurant(): array
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        $restaurant->branches()->create(['name' => 'Main branch', 'is_default' => true]);
        $restaurant->attachMember($user, RestaurantRole::Owner);

        return [$user, $restaurant];
    }

    protected function attachMember(Restaurant $restaurant, RestaurantRole $role): User
    {
        $user = User::factory()->create();
        $restaurant->attachMember($user, $role);

        return $user;
    }

    protected function actingAsMember(User $user, Restaurant $restaurant): static
    {
        $branch = $restaurant->defaultBranch() ?? $restaurant->branches()->first();

        return $this->actingAs($user)->withSession([
            'current_restaurant_id' => $restaurant->id,
            'current_branch_id' => $branch?->id,
        ]);
    }
}
