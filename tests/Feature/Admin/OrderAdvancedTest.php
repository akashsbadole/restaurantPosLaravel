<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\RestaurantRole;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class OrderAdvancedTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPlans();
    }

    /** @return array{0: User, 1: Restaurant} */
    private function setupOwner(): array
    {
        return $this->createOwnerWithRestaurant();
    }

    private function createMenuItem(Restaurant $restaurant, array $attributes = []): MenuItem
    {
        $category = $restaurant->menuCategories()->create(['name' => fake()->word()]);

        return $restaurant->menuItems()->create(array_merge([
            'category_id' => $category->id,
            'name' => fake()->word().' '.fake()->word(),
            'price_paise' => fake()->numberBetween(100, 50000),
            'is_available' => true,
        ], $attributes));
    }

    private function createDiningTable(Restaurant $restaurant, array $attributes = []): DiningTable
    {
        $branch = $restaurant->defaultBranch() ?? $restaurant->branches()->first();

        return $restaurant->diningTables()->create(array_merge([
            'branch_id' => $branch?->id,
            'name' => fake()->unique()->word(),
            'capacity' => fake()->numberBetween(2, 10),
            'is_active' => true,
        ], $attributes));
    }

    private function createOrder(Restaurant $restaurant, User $creator, array $attributes = []): Order
    {
        $table = $this->createDiningTable($restaurant);
        $branch = $restaurant->defaultBranch() ?? $restaurant->branches()->first();

        return Order::create(array_merge([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch?->id,
            'dining_table_id' => $table->id,
            'code' => 'ORD-'.strtoupper(fake()->unique()->lexify('????')),
            'type' => OrderType::DineIn,
            'status' => OrderStatus::Pending,
            'subtotal_paise' => 10000,
            'discount_paise' => 0,
            'tax_paise' => 1800,
            'total_paise' => 11800,
            'payment_status' => 'unpaid',
            'paid_paise' => 0,
            'due_paise' => 11800,
            'created_by' => $creator->id,
        ], $attributes));
    }

    public function test_owner_can_view_orders_index(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $user);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Orders')
            ->assertSee($order->code);
    }

    public function test_manager_can_view_orders_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.orders.index'))
            ->assertOk();
    }

    public function test_cashier_can_view_orders_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.orders.index'))
            ->assertOk();
    }

    public function test_waiter_can_view_orders_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.orders.index'))
            ->assertOk();
    }

    public function test_kitchen_can_view_orders_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);

        $this->actingAsMember($kitchen, $restaurant)
            ->get(route('admin.orders.index'))
            ->assertOk();
    }

    public function test_owner_can_view_order_details(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $user);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.orders.show', $order->id))
            ->assertOk()
            ->assertSee($order->code)
            ->assertSee('Pending');
    }

    public function test_owner_can_update_order_status_to_preparing(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Preparing->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::Preparing->value,
        ]);
    }

    public function test_owner_can_update_order_status_to_ready(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Preparing]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Ready->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::Ready->value,
        ]);
    }

    public function test_owner_can_update_order_status_to_served(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Ready]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Served->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::Served->value,
        ]);
    }

    public function test_owner_can_update_order_status_to_completed(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Served]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Completed->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::Completed->value,
        ]);
    }

    public function test_owner_can_cancel_order_with_reason(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Cancelled->value,
                'cancelled_reason' => 'Customer requested cancellation',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::Cancelled->value,
            'cancelled_reason' => 'Customer requested cancellation',
        ]);
    }

    public function test_cashier_can_cancel_order(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Cancelled->value,
                'cancelled_reason' => 'Customer cancelled',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_waiter_cannot_cancel_order(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);

        $this->actingAsMember($waiter, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Cancelled->value,
                'cancelled_reason' => 'Customer cancelled',
            ])
            ->assertForbidden();
    }

    public function test_kitchen_cannot_cancel_order(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);

        $this->actingAsMember($kitchen, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Cancelled->value,
                'cancelled_reason' => 'Customer cancelled',
            ])
            ->assertForbidden();
    }

    public function test_invalid_status_transition_rejected(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Preparing->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_same_status_transition_is_idempotent(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Served]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Served->value,
            ])
            ->assertRedirect()
            ->assertSessionHas('status')
            ->assertSessionMissing('error');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => OrderStatus::Served->value,
        ]);
    }

    public function test_same_status_transition_returns_json_success(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Served]);

        $this->actingAsMember($owner, $restaurant)
            ->postJson(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Served->value,
            ])
            ->assertOk()
            ->assertJsonPath('status', function ($value) {
                return is_string($value);
            });
    }

    public function test_owner_can_settle_order_payment(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed, 'due_paise' => 11800]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.settle', $order->id), [
                'payment_method' => 'cash',
                'amount_paise' => 11800,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('order_payments', [
            'order_id' => $order->id,
            'method' => 'cash',
            'amount_paise' => 11800,
        ]);
    }

    public function test_owner_can_settle_order_with_multiple_payments(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed, 'due_paise' => 11800]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.settle', $order->id), [
                'payments' => [
                    ['method' => 'cash', 'amount_paise' => 5000],
                    ['method' => 'upi', 'amount_paise' => 6800],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('order_payments', [
            'order_id' => $order->id,
            'method' => 'cash',
            'amount_paise' => 5000,
        ]);
        $this->assertDatabaseHas('order_payments', [
            'order_id' => $order->id,
            'method' => 'upi',
            'amount_paise' => 6800,
        ]);
    }

    public function test_cashier_can_settle_order(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed, 'due_paise' => 11800]);

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.orders.settle', $order->id), [
                'payment_method' => 'card',
                'amount_paise' => 11800,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_waiter_cannot_settle_order(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed, 'due_paise' => 11800]);

        $this->actingAsMember($waiter, $restaurant)
            ->post(route('admin.orders.settle', $order->id), [
                'payment_method' => 'cash',
                'amount_paise' => 11800,
            ])
            ->assertForbidden();
    }

    public function test_owner_can_settle_split_payment(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed, 'due_paise' => 11800]);

        $item1 = $this->createMenuItem($restaurant);
        $item2 = $this->createMenuItem($restaurant);

        OrderItem::create([
            'order_id' => $order->id,
            'menu_item_id' => $item1->id,
            'name' => 'Item 1',
            'unit_price_paise' => 5000,
            'qty' => 1,
            'line_total_paise' => 5000,
            'guest_label' => 'Guest A',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'menu_item_id' => $item2->id,
            'name' => 'Item 2',
            'unit_price_paise' => 5000,
            'qty' => 1,
            'line_total_paise' => 5000,
            'guest_label' => 'Guest B',
        ]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.settle-split', $order->id), [
                'guest_label' => 'Guest A',
                'payment_method' => 'cash',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_owner_can_assign_split_labels(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);
        $item1 = $this->createMenuItem($restaurant);
        $item2 = $this->createMenuItem($restaurant);

        $oi1 = OrderItem::create([
            'order_id' => $order->id,
            'menu_item_id' => $item1->id,
            'name' => 'Item 1',
            'unit_price_paise' => 5000,
            'qty' => 1,
            'line_total_paise' => 5000,
        ]);
        $oi2 = OrderItem::create([
            'order_id' => $order->id,
            'menu_item_id' => $item2->id,
            'name' => 'Item 2',
            'unit_price_paise' => 5000,
            'qty' => 1,
            'line_total_paise' => 5000,
        ]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.assign-split', $order->id), [
                'labels' => [
                    ['item_id' => $oi1->id, 'guest_label' => 'Guest A'],
                    ['item_id' => $oi2->id, 'guest_label' => 'Guest B'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('order_items', [
            'id' => $oi1->id,
            'guest_label' => 'Guest A',
        ]);
        $this->assertDatabaseHas('order_items', [
            'id' => $oi2->id,
            'guest_label' => 'Guest B',
        ]);
    }

    public function test_owner_can_process_refund(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, [
            'status' => OrderStatus::Completed,
            'paid_paise' => 11800,
            'due_paise' => 0,
        ]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.refund', $order->id), [
                'refund_paise' => 5000,
                'refund_reason' => 'Partial refund for quality issue',
                'restock' => true,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'refund_paise' => 5000,
            'refund_reason' => 'Partial refund for quality issue',
        ]);
    }

    public function test_cashier_cannot_process_refund(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $order = $this->createOrder($restaurant, $owner, [
            'status' => OrderStatus::Completed,
            'paid_paise' => 11800,
            'due_paise' => 0,
        ]);

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.orders.refund', $order->id), [
                'refund_paise' => 5000,
            ])
            ->assertForbidden();
    }

    public function test_owner_can_update_order_items_when_pending(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);
        $item1 = $this->createMenuItem($restaurant, ['price_paise' => 5000]);
        $item2 = $this->createMenuItem($restaurant, ['price_paise' => 3000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.items', $order->id), [
                'items' => [
                    ['menu_item_id' => $item1->id, 'qty' => 2],
                    ['menu_item_id' => $item2->id, 'qty' => 1],
                ],
                'discount_paise' => 1000,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'menu_item_id' => $item1->id,
            'qty' => 2,
        ]);
    }

    public function test_cannot_update_items_on_preparing_order(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Preparing]);
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.items', $order->id), [
                'items' => [
                    ['menu_item_id' => $item->id, 'qty' => 1],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_orders_index_filters_by_status(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $pendingOrder = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending, 'code' => 'ORD-PENDING']);
        $completedOrder = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed, 'code' => 'ORD-COMPLETED']);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.orders.index', ['status' => OrderStatus::Pending->value]))
            ->assertOk()
            ->assertSee('ORD-PENDING')
            ->assertDontSee('ORD-COMPLETED');
    }

    public function test_orders_index_filters_by_type(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $dineInOrder = $this->createOrder($restaurant, $owner, ['type' => OrderType::DineIn, 'code' => 'ORD-DINEIN']);
        $takeawayOrder = $this->createOrder($restaurant, $owner, ['type' => OrderType::Takeaway, 'code' => 'ORD-TAKEAWAY']);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.orders.index', ['type' => OrderType::Takeaway->value]))
            ->assertOk()
            ->assertSee('ORD-TAKEAWAY')
            ->assertDontSee('ORD-DINEIN');
    }

    public function test_orders_index_filters_by_payment_status(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $unpaidOrder = $this->createOrder($restaurant, $owner, ['payment_status' => 'unpaid', 'code' => 'ORD-UNPAID']);
        $paidOrder = $this->createOrder($restaurant, $owner, ['payment_status' => 'paid', 'code' => 'ORD-PAID']);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.orders.index', ['payment_status' => 'unpaid']))
            ->assertOk()
            ->assertSee('ORD-UNPAID')
            ->assertDontSee('ORD-PAID');
    }

    public function test_cross_tenant_order_isolation(): void
    {
        [$owner1, $restaurant1] = $this->setupOwner();
        [$owner2, $restaurant2] = $this->setupOwner();

        $order1 = $this->createOrder($restaurant1, $owner1, ['code' => 'ORD-RESTAURANT1']);
        $order2 = $this->createOrder($restaurant2, $owner2, ['code' => 'ORD-RESTAURANT2']);

        $this->actingAsMember($owner1, $restaurant1)
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('ORD-RESTAURANT1')
            ->assertDontSee('ORD-RESTAURANT2');

        $this->actingAsMember($owner1, $restaurant1)
            ->get(route('admin.orders.show', $order2->id))
            ->assertNotFound();
    }

    public function test_order_status_change_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.status', $order->id), [
                'status' => OrderStatus::Preparing->value,
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'order.status_changed',
            'auditable_id' => $order->id,
        ]);
    }

    public function test_order_payment_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed, 'due_paise' => 11800]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.settle', $order->id), [
                'payment_method' => 'cash',
                'amount_paise' => 11800,
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'order.payment_settled',
            'auditable_id' => $order->id,
        ]);
    }

    public function test_order_refund_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, [
            'status' => OrderStatus::Completed,
            'paid_paise' => 11800,
            'due_paise' => 0,
        ]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.refund', $order->id), [
                'refund_paise' => 5000,
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'order.refunded',
            'auditable_id' => $order->id,
        ]);
    }

    public function test_order_items_update_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Pending]);
        $item = $this->createMenuItem($restaurant);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.orders.items', $order->id), [
                'items' => [
                    ['menu_item_id' => $item->id, 'qty' => 1],
                ],
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'order.items_updated',
            'auditable_id' => $order->id,
        ]);
    }

    public function test_owner_can_view_order_receipt(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed]);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.orders.receipt', $order->id))
            ->assertOk()
            ->assertSee($order->code);
    }

    public function test_owner_can_view_order_receipt_pdf(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $order = $this->createOrder($restaurant, $owner, ['status' => OrderStatus::Completed]);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.orders.receipt.pdf', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
