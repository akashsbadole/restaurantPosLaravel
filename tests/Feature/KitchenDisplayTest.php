<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RestaurantRole;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Notifications\NewOrderPlaced;
use App\Notifications\OrderStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class KitchenDisplayTest extends TestCase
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

    private function placeOrder(User $user, Restaurant $restaurant, MenuItem $item, array $extra = []): Order
    {
        $response = $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), array_merge([
            'type' => 'takeaway',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ], $extra));

        $order = Order::latest('created_at')->first();

        return $order;
    }

    public function test_kitchen_screen_renders_active_orders(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $order = $this->placeOrder($user, $restaurant, $item);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.kitchen.index'))
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Pizza');
    }

    public function test_kitchen_screen_hides_terminal_orders(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $order = $this->placeOrder($user, $restaurant, $item);
        $order->update(['status' => OrderStatus::Completed]);

        // Clear the "Order created" flash left by placeOrder so it does not
        // mask the assertion about the kitchen board contents.
        $this->flushSession();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.kitchen.index'))
            ->assertOk()
            ->assertDontSee($order->code);
    }

    public function test_kitchen_json_returns_active_orders_with_items_and_transitions(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $order = $this->placeOrder($user, $restaurant, $item, ['type' => 'dine_in', 'table_number' => '5']);

        $response = $this->actingAsMember($user, $restaurant)
            ->getJson(route('admin.kitchen.orders'))
            ->assertOk()
            ->assertJsonStructure([
                'orders' => [['id', 'code', 'status', 'items' => [['name', 'qty']], 'next_statuses']],
                'server_time',
            ]);

        $payload = $response->json('orders')[0];
        $this->assertSame($order->id, $payload['id']);
        $this->assertSame('pending', $payload['status']);
        $this->assertSame('5', $payload['table_number']);
        $this->assertSame('Pizza', $payload['items'][0]['name']);
        $this->assertSame(['preparing', 'cancelled'], array_column($payload['next_statuses'], 'value'));
    }

    public function test_kitchen_json_excludes_completed_orders(): void
    {
        [$user, $restaurant, $item] = $this->setupMenu();
        $order = $this->placeOrder($user, $restaurant, $item);
        $order->update(['status' => OrderStatus::Cancelled]);

        $response = $this->actingAsMember($user, $restaurant)
            ->getJson(route('admin.kitchen.orders'))
            ->assertOk();

        $this->assertSame([], $response->json('orders'));
    }

    public function test_kitchen_role_member_can_view_display(): void
    {
        [$owner, $restaurant, $item] = $this->setupMenu();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);

        $this->actingAsMember($kitchen, $restaurant)
            ->get(route('admin.kitchen.index'))
            ->assertOk();

        $this->actingAsMember($kitchen, $restaurant)
            ->getJson(route('admin.kitchen.orders'))
            ->assertOk();
    }

    public function test_placing_an_order_notifies_other_members(): void
    {
        Notification::fake();
        [$owner, $restaurant, $item] = $this->setupMenu();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $order = $this->placeOrder($owner, $restaurant, $item);

        Notification::assertSentTo($waiter, NewOrderPlaced::class);
        Notification::assertNotSentTo($owner, NewOrderPlaced::class);
    }

    public function test_status_change_notifies_other_members(): void
    {
        Notification::fake();
        [$owner, $restaurant, $item] = $this->setupMenu();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);
        $order = $this->placeOrder($owner, $restaurant, $item);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'preparing'])
            ->assertRedirect();

        Notification::assertSentTo($kitchen, OrderStatusChanged::class, function (OrderStatusChanged $notification) use ($order) {
            return $notification->order->is($order)
                && $notification->from === OrderStatus::Pending
                && $notification->to === OrderStatus::Preparing;
        });
        Notification::assertNotSentTo($owner, OrderStatusChanged::class);
    }

    public function test_notification_bell_shows_unread_and_marks_read(): void
    {
        [$owner, $restaurant, $item] = $this->setupMenu();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->placeOrder($owner, $restaurant, $item);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('New order', false);

        $this->assertSame(1, $waiter->unreadNotifications()->count());

        $this->actingAsMember($waiter, $restaurant)
            ->post(route('admin.notifications.readAll'))
            ->assertRedirect();

        $this->assertSame(0, $waiter->unreadNotifications()->count());
    }

    public function test_mark_read_redirects_to_safe_target(): void
    {
        [$owner, $restaurant, $item] = $this->setupMenu();

        $order = $this->placeOrder($owner, $restaurant, $item);
        $owner->notify(new NewOrderPlaced($order));
        $notification = $owner->notifications()->first();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.notifications.read', $notification->id), ['redirect' => 'https://evil.example'])
            ->assertRedirect(url('/admin'));
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.notifications.read', $notification->id), ['redirect' => '/admin/orders']);
        $this->assertSame(1, $owner->notifications()->whereNotNull('read_at')->count());
    }
}
