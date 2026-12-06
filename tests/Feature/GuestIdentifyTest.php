<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class GuestIdentifyTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_guest_cookie_is_set_and_persists_across_orders(): void
    {
        $this->seedPlans();
        [, $restaurant] = $this->createOwnerWithRestaurant();
        $item = $restaurant->menuItems()->create([
            'name' => 'Tea',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $menu = $this->get(route('guest.order', ['restaurant' => $restaurant, 'table' => 'T1']));
        $menu->assertOk();

        $guestCookie = collect($menu->headers->getCookies())->first(fn ($c) => $c->getName() === 'appixen_guest');
        $this->assertNotNull($guestCookie, 'Guest cookie should be set.');

        $payload = [
            'customer_name' => 'Rahul',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ];

        $this->withCookie('appixen_guest', $guestCookie->getValue())
            ->postJson(route('guest.order.store', ['restaurant' => $restaurant, 'table' => 'T1']), $payload)
            ->assertOk()
            ->assertJsonStructure(['code', 'redirect_url']);

        $this->withCookie('appixen_guest', $guestCookie->getValue())
            ->postJson(route('guest.order.store', ['restaurant' => $restaurant, 'table' => 'T1']), $payload)
            ->assertOk();

        $orders = Order::query()->orderBy('id')->get();
        $this->assertCount(2, $orders);
        $this->assertNotNull($orders[0]->guest_id);
        $this->assertSame($orders[0]->guest_id, $orders[1]->guest_id);
    }
}
