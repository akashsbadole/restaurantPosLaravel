<?php

namespace Tests\Feature;

use App\Enums\RestaurantRole;
use App\Models\AuditLog;
use App\Models\DiningTable;
use App\Models\Inventory;
use App\Models\MenuItem;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class OwnerPainPointSmokeTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_reports_expenses_audit_pages_render_and_export_works(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsMember($user, $restaurant)->get(route('admin.reports.index'))->assertOk();
        $this->actingAsMember($user, $restaurant)->get(route('admin.reports.export'))->assertOk();
        $this->actingAsMember($user, $restaurant)->get(route('admin.expenses.index'))->assertOk();
        $this->actingAsMember($user, $restaurant)->get(route('admin.audit-logs.index'))->assertOk();
    }

    public function test_expense_purchase_create_audit_logs_and_profit_inputs_exist(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsMember($user, $restaurant)->post(route('admin.expenses.store'), [
            'category' => 'Gas',
            'vendor_name' => 'Vendor',
            'amount' => 500,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'cash',
            'notes' => 'test',
        ])->assertRedirect();

        $this->actingAsMember($user, $restaurant)->post(route('admin.purchases.store'), [
            'supplier_name' => 'Supplier',
            'item_name' => 'Oil',
            'quantity' => 2,
            'unit' => 'ltr',
            'amount' => 300,
            'purchase_date' => now()->toDateString(),
            'payment_method' => 'upi',
            'notes' => 'test',
        ])->assertRedirect();

        $this->assertDatabaseHas('expenses', ['restaurant_id' => $restaurant->id, 'category' => 'Gas', 'amount_paise' => 50000]);
        $this->assertDatabaseHas('purchases', ['restaurant_id' => $restaurant->id, 'item_name' => 'Oil', 'total_paise' => 30000]);
        $this->assertTrue(AuditLog::query()->where('action', 'expense.created')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'purchase.created')->exists());
    }

    public function test_cancel_restock_and_role_permissions_for_settle_refund(): void
    {
        $this->seedPlans();
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $item = MenuItem::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Tea',
            'price_paise' => 10000,
            'is_available' => true,
            'is_sold_out' => false,
            'sort_order' => 0,
        ]);
        Inventory::query()->create([
            'restaurant_id' => $restaurant->id,
            'menu_item_id' => $item->id,
            'quantity' => 5,
            'reorder_point' => 1,
            'max_stock' => 9999,
            'status' => 'in_stock',
        ]);
        $table = DiningTable::query()->create(['restaurant_id' => $restaurant->id, 'name' => 'T1', 'is_active' => true]);

        $this->actingAsMember($owner, $restaurant)->post(route('admin.pos.orders.store'), [
            'type' => 'dine_in',
            'dining_table_id' => $table->id,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'paid_paise' => 10000,
            'items' => [['menu_item_id' => $item->id, 'qty' => 2]],
        ])->assertRedirect();

        $this->assertSame(3, Inventory::query()->where('menu_item_id', $item->id)->value('quantity'));
        $order = Order::query()->firstOrFail();

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.orders.settle', $order), ['payment_method' => 'cash', 'amount_paise' => 1])
            ->assertRedirect();

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.orders.refund', $order), ['refund_paise' => 100, 'refund_reason' => 'x'])
            ->assertForbidden();

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.orders.status', $order), ['status' => 'cancelled', 'cancelled_reason' => 'test'])
            ->assertRedirect();

        $this->assertSame(5, Inventory::query()->where('menu_item_id', $item->id)->value('quantity'));
        $order->refresh();
        $this->assertSame('cancelled', $order->status->value);
        $this->assertTrue(AuditLog::query()->where('action', 'order.status_changed')->exists());
    }
}
