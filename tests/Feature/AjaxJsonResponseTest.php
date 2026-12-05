<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class AjaxJsonResponseTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Restaurant, 2: MenuItem}
     */
    private function setupMenu(): array
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $category = $restaurant->menuCategories()->create(['name' => 'Mains']);
        $item = $restaurant->menuItems()->create([
            'category_id' => $category->id,
            'name' => 'Pizza',
            'price_paise' => 30000,
        ]);

        return [$user, $restaurant, $item];
    }

    private function placeOrder(User $user, Restaurant $restaurant, MenuItem $item): Order
    {
        $this->actingAsMember($user, $restaurant)->postJson(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ])->assertOk();

        return Order::sole();
    }

    public function test_pos_store_returns_json_when_requested(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();

        $response = $this->actingAsMember($user, $restaurant)->postJson(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'items' => [['menu_item_id' => $item->id, 'qty' => 2]],
        ]);

        $response->assertOk()
            ->assertJsonStructure(['order_id', 'code', 'redirect_url']);

        $order = Order::sole();
        $this->assertSame($order->id, $response->json('order_id'));
    }

    public function test_order_status_returns_json_when_requested(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $order = $this->placeOrder($user, $restaurant, $item);

        $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.orders.status', $order), ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonStructure(['status']);

        $this->assertSame(OrderStatus::Preparing, $order->refresh()->status);
    }

    public function test_order_status_invalid_transition_returns_json_error(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $order = $this->placeOrder($user, $restaurant, $item);

        $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.orders.status', $order), ['status' => 'completed'])
            ->assertStatus(422)
            ->assertJsonStructure(['message']);
    }

    public function test_menu_category_store_returns_json_when_requested(): void
    {
        [$user, $restaurant] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.menu.categories.store'), ['name' => 'Starters'])
            ->assertOk()
            ->assertJsonStructure(['status']);
    }

    public function test_inventory_update_returns_json_when_requested(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)
            ->putJson(route('admin.inventory.update', $item), [
                'quantity' => 10,
                'reorder_point' => 2,
            ])
            ->assertOk()
            ->assertJsonStructure(['status']);
    }

    public function test_table_store_returns_json_when_requested(): void
    {
        [$user, $restaurant] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.tables.store'), ['name' => 'T1'])
            ->assertOk()
            ->assertJsonStructure(['status']);
    }

    public function test_non_json_request_still_redirects(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $order = $this->placeOrder($user, $restaurant, $item);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'preparing'])
            ->assertRedirect();
    }

    public function test_kitchen_page_renders_new_window_control(): void
    {
        [$user, $restaurant] = $this->setupMenu();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.kitchen.index'))
            ->assertOk()
            ->assertSee(__('Open in new window'));
    }

    public function test_order_show_page_renders(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $order = $this->placeOrder($user, $restaurant, $item);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee(__('Save items'));
    }
}
