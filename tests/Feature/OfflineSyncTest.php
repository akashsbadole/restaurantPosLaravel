<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class OfflineSyncTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_replayed_client_uuid_creates_single_order(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $item = $restaurant->menuItems()->create([
            'name' => 'Tea',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $payload = [
            'type' => 'takeaway',
            'client_uuid' => 'abc-123-offline',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ];

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), $payload)->assertRedirect();
        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), $payload)->assertRedirect();

        $this->assertSame(1, Order::query()->count());
    }
}
