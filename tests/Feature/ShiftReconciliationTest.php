<?php

namespace Tests\Feature;

use App\Models\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class ShiftReconciliationTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_cash_sales_flow_into_expected_cash_on_close(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $item = $restaurant->menuItems()->create([
            'name' => 'Meal',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000])
            ->assertRedirect();

        $shift = Shift::query()->firstOrFail();
        $this->assertTrue($shift->isOpen());

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ])->assertRedirect();

        $this->assertDatabaseHas('shift_transactions', [
            'shift_id' => $shift->id,
            'type' => 'sale',
            'method' => 'cash',
            'amount_paise' => 10000,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.shifts.close'), ['closing_counted' => 1100])
            ->assertRedirect();

        $shift->refresh();
        // 1000 float (100000p) + 1000 cash sale (10000p) = 110000p expected; counted 1100 (110000p) => 0 difference.
        $this->assertSame(110000, $shift->expected_cash_paise);
        $this->assertSame(110000, $shift->closing_counted_paise);
        $this->assertSame(0, $shift->difference_paise);
        $this->assertFalse($shift->isOpen());
    }

    public function test_require_shift_blocks_pos_without_open_shift(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('require_shift', '1');
        $item = $restaurant->menuItems()->create([
            'name' => 'Meal',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
        ]);

        $this->actingAsMember($user, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'takeaway',
            'items' => [['menu_item_id' => $item->id, 'qty' => 1]],
        ])->assertSessionHasErrors('shift');
    }
}
