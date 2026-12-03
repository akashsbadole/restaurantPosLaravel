<?php

namespace Database\Factories;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Restaurant>
 */
class RestaurantFactory extends Factory
{
    protected $model = Restaurant::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company().' Kitchen',
            'slug' => fake()->unique()->slug(4),
            'status' => Restaurant::STATUS_ACTIVE,
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
            'tax_mode' => 'inclusive',
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => Restaurant::STATUS_SUSPENDED,
        ]);
    }
}
