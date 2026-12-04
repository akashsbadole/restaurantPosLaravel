<?php

namespace Tests\Feature;

use App\Enums\OrderType;
use App\Models\MenuCategory;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class QrMenuTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_admin_can_download_table_qr_pdf(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $response = $this->actingAsMember($user, $restaurant)
            ->get(route('admin.qr-menu.pdf'));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_admin_can_customize_tables(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.qr-menu.tables'), ['tables' => "A1\nB2\nC3"])
            ->assertRedirect();

        $this->assertSame(['A1', 'B2', 'C3'], json_decode($restaurant->fresh()->setting('qr_tables'), true));
    }

    public function test_guest_can_view_menu_and_place_order_with_name_and_table(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $category = $restaurant->menuCategories()->create(['name' => 'Mains']);
        $item = $restaurant->menuItems()->create([
            'category_id' => $category->id,
            'name' => 'Pizza',
            'price_paise' => 30000,
        ]);

        $this->get(route('guest.order', ['restaurant' => $restaurant, 'table' => 'T5']))
            ->assertOk()
            ->assertSee('T5')
            ->assertSee('Pizza');

        $this->post(route('guest.order.store', ['restaurant' => $restaurant, 'table' => 'T5']), [
            'customer_name' => 'Rahul',
            'items' => [['menu_item_id' => $item->id, 'qty' => 2]],
        ])->assertRedirect();

        $order = Order::sole();
        $this->assertSame('Rahul', $order->customer_name);
        $this->assertSame('T5', $order->table_number);
        $this->assertSame(OrderType::DineIn, $order->type);
        $this->assertSame(60000, $order->total_paise);
        $this->assertSame(2, $order->items()->first()->qty);

        $this->get(route('guest.order.confirmation', [
            'restaurant' => $restaurant,
            'table' => 'T5',
            'order' => $order->id,
        ]))->assertOk()->assertSee('Rahul');
    }

    public function test_guest_order_requires_a_name(): void
    {
        $this->seedPlans();
        [, $restaurant] = $this->createOwnerWithRestaurant();
        $category = MenuCategory::create(['restaurant_id' => $restaurant->id, 'name' => 'Mains']);
        $item = $restaurant->menuItems()->create([
            'category_id' => $category->id,
            'name' => 'Pizza',
            'price_paise' => 30000,
        ]);

        $this->post(route('guest.order.store', ['restaurant' => $restaurant, 'table' => '1']), [
            'customer_name' => '',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ])->assertSessionHasErrors('customer_name');
    }

    public function test_guest_order_requires_at_least_one_item(): void
    {
        $this->seedPlans();
        [, $restaurant] = $this->createOwnerWithRestaurant();
        $category = MenuCategory::create(['restaurant_id' => $restaurant->id, 'name' => 'Mains']);
        $item = $restaurant->menuItems()->create([
            'category_id' => $category->id,
            'name' => 'Pizza',
            'price_paise' => 30000,
        ]);

        $this->post(route('guest.order.store', ['restaurant' => $restaurant, 'table' => '1']), [
            'customer_name' => 'Rahul',
            'items' => [['menu_item_id' => $item->id, 'qty' => 0]],
        ])->assertSessionHasErrors('items');
    }
}
