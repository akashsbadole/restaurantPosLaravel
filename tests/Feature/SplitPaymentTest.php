<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class SplitPaymentTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_settle_accepts_multiple_payment_methods(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $order = Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'code' => '#00001',
            'type' => 'dine_in',
            'status' => 'completed',
            'subtotal_paise' => 10000,
            'tax_paise' => 0,
            'total_paise' => 10000,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'paid_paise' => 4000,
            'due_paise' => 6000,
            'created_by' => $user->id,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.settle', $order), [
                'payments' => [
                    ['method' => 'cash', 'amount_paise' => 3000],
                    ['method' => 'upi', 'amount_paise' => 3000],
                ],
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame(0, $order->due_paise);
        $this->assertSame(10000, $order->paid_paise);
        $this->assertCount(2, $order->payments);
    }

    public function test_guest_split_settlement_records_partial_payment(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $order = Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'code' => '#00002',
            'type' => 'dine_in',
            'status' => 'completed',
            'subtotal_paise' => 10000,
            'tax_paise' => 0,
            'total_paise' => 10000,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'paid_paise' => 0,
            'due_paise' => 10000,
            'created_by' => $user->id,
        ]);
        $order->items()->create([
            'menu_item_id' => null,
            'name' => 'A',
            'unit_price_paise' => 6000,
            'qty' => 1,
            'line_total_paise' => 6000,
            'guest_label' => 'A',
        ]);
        $order->items()->create([
            'menu_item_id' => null,
            'name' => 'B',
            'unit_price_paise' => 4000,
            'qty' => 1,
            'line_total_paise' => 4000,
            'guest_label' => 'B',
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.orders.settle-split', $order), [
                'guest_label' => 'A',
                'payment_method' => 'upi',
            ])
            ->assertRedirect();

        $order->refresh();
        // Guest A share = 6000 of 10000 total.
        $this->assertSame(6000, $order->paid_paise);
        $this->assertSame(4000, $order->due_paise);
        $this->assertSame('partial', $order->payment_status);
    }
}
