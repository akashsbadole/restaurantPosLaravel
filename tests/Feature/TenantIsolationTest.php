<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Support\CurrentRestaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_global_scope_limits_queries_to_current_restaurant(): void
    {
        [$ownerA, $restaurantA] = $this->createOwnerWithRestaurant();
        [, $restaurantB] = $this->createOwnerWithRestaurant();

        $a = $restaurantA->customers()->create(['name' => 'A customer']);
        $restaurantB->customers()->create(['name' => 'B customer']);

        app(CurrentRestaurant::class)->setUser($ownerA);
        app(CurrentRestaurant::class)->setRestaurant($restaurantA);

        $this->assertCount(1, Customer::all());
        $this->assertSame($a->id, Customer::first()->id);
        $this->assertCount(2, Customer::withoutRestaurantScope()->get());
    }

    public function test_cross_tenant_customer_is_not_resolvable(): void
    {
        [$ownerA, $restaurantA] = $this->createOwnerWithRestaurant();
        [, $restaurantB] = $this->createOwnerWithRestaurant();

        $b = $restaurantB->customers()->create(['name' => 'B customer']);

        $this->actingAsMember($ownerA, $restaurantA)
            ->get("/admin/customers/{$b->id}")
            ->assertNotFound();
    }

    public function test_restaurant_id_is_autofilled_on_create(): void
    {
        [$ownerA, $restaurantA] = $this->createOwnerWithRestaurant();

        app(CurrentRestaurant::class)->setUser($ownerA);
        app(CurrentRestaurant::class)->setRestaurant($restaurantA);

        $customer = Customer::create(['name' => 'Autofilled']);

        $this->assertSame($restaurantA->id, $customer->restaurant_id);
    }
}
