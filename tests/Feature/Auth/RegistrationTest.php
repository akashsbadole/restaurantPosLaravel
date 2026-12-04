<?php

namespace Tests\Feature\Auth;

use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $this->seed(PlanSeeder::class);

        $response = $this->post('/register', [
            'restaurant_name' => 'Testaurant',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'accept_terms' => '1',
            'marketing_consent' => '0',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('billing.plans', absolute: false));

        $this->assertDatabaseHas('restaurants', ['name' => 'Testaurant']);
        $this->assertDatabaseHas('subscriptions', ['status' => 'trialing']);
    }
}
