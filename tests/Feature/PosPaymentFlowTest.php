<?php

namespace Tests\Feature;

use App\Enums\RestaurantRole;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class PosPaymentFlowTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_pos_checkout_stores_payment_table_waiter_and_due(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);
        $table = DiningTable::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'T1',
            'waiter_id' => $waiter->id,
            'is_active' => true,
        ]);
        $item = MenuItem::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Tea',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
            'sort_order' => 0,
        ]);

        $response = $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'dine_in',
            'dining_table_id' => $table->id,
            'customer_name' => 'Walk-in',
            'customer_phone' => '9999999999',
            'discount_paise' => 1000,
            'discount_reason' => 'Regular',
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'paid_paise' => 5000,
            'items' => [
                ['menu_item_id' => $item->id, 'qty' => 1],
            ],
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame($table->id, $order->dining_table_id);
        $this->assertSame($waiter->id, $order->waiter_id);
        $this->assertSame('T1', $order->table_number);
        $this->assertSame('cash', $order->payment_method);
        $this->assertSame('partial', $order->payment_status);
        $this->assertSame(5000, $order->paid_paise);
        $this->assertSame(4000, $order->due_paise);
        $this->assertSame(1000, $order->discount_paise);
        $this->assertSame('9999999999', $order->customer_phone);
    }

    public function test_manager_can_settle_due_and_refund(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $order = Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'code' => '#00001',
            'type' => 'takeaway',
            'status' => 'completed',
            'subtotal_paise' => 10000,
            'discount_paise' => 0,
            'tax_paise' => 0,
            'total_paise' => 10000,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'paid_paise' => 4000,
            'due_paise' => 6000,
            'created_by' => $user->id,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.settle', $order), ['payment_method' => 'upi', 'amount_paise' => 6000])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(0, $order->due_paise);
        $this->assertSame(10000, $order->paid_paise);
        $this->assertSame('upi', $order->payment_method);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.refund', $order), ['refund_paise' => 2000, 'refund_reason' => 'Complaint'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(2000, $order->refund_paise);
        $this->assertSame(8000, $order->paid_paise);
        $this->assertSame(2000, $order->due_paise);
        $this->assertSame('partial', $order->payment_status);
    }
}
