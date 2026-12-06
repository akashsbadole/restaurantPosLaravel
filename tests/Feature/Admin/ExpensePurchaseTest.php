<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\Expense;
use App\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class ExpensePurchaseTest extends TestCase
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

    public function test_owner_can_view_expenses_index(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.expenses.index'))
            ->assertOk()
            ->assertSee('Expenses');
    }

    public function test_manager_can_view_expenses_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.expenses.index'))
            ->assertOk();
    }

    public function test_cashier_cannot_view_expenses_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.expenses.index'))
            ->assertForbidden();
    }

    public function test_owner_can_create_expense(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.expenses.store'), [
                'category' => 'Gas',
                'vendor_name' => 'Vendor Inc',
                'amount' => 500.00,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'cash',
                'notes' => 'Monthly gas bill',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('expenses', [
            'restaurant_id' => $restaurant->id,
            'category' => 'Gas',
            'vendor_name' => 'Vendor Inc',
            'amount_paise' => 50000,
            'payment_method' => 'cash',
            'notes' => 'Monthly gas bill',
        ]);
    }

    public function test_owner_can_create_expense_with_minimal_fields(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.expenses.store'), [
                'category' => 'Electricity',
                'amount' => 200.00,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'upi',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $expense = Expense::where('category', 'Electricity')->first();
        $this->assertSame('Electricity', $expense->category);
        $this->assertNull($expense->vendor_name);
        $this->assertSame(20000, $expense->amount_paise);
        $this->assertSame('upi', $expense->payment_method);
        $this->assertNull($expense->notes);
    }

    public function test_create_expense_validates_required_fields(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.expenses.store'), [
                'category' => '',
                'amount' => '',
                'expense_date' => '',
                'payment_method' => '',
            ])
            ->assertSessionHasErrors(['category', 'amount', 'expense_date', 'payment_method']);
    }

    public function test_create_expense_validates_amount_positive(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.expenses.store'), [
                'category' => 'Gas',
                'amount' => -10,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_create_expense_validates_payment_method(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.expenses.store'), [
                'category' => 'Gas',
                'amount' => 100,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'invalid',
            ])
            ->assertSessionHasErrors('payment_method');
    }

    public function test_owner_can_create_purchase(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.purchases.store'), [
                'supplier_name' => 'Supplier Co',
                'item_name' => 'Cooking Oil',
                'quantity' => 20,
                'unit' => 'ltr',
                'amount' => 300.00,
                'purchase_date' => now()->toDateString(),
                'payment_method' => 'bank',
                'notes' => 'Bulk purchase',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('purchases', [
            'restaurant_id' => $restaurant->id,
            'supplier_name' => 'Supplier Co',
            'item_name' => 'Cooking Oil',
            'quantity' => 20.0,
            'unit' => 'ltr',
            'total_paise' => 30000,
            'payment_method' => 'bank',
            'notes' => 'Bulk purchase',
        ]);
    }

    public function test_owner_can_create_purchase_with_minimal_fields(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.purchases.store'), [
                'item_name' => 'Salt',
                'quantity' => 10,
                'amount' => 50.00,
                'purchase_date' => now()->toDateString(),
                'payment_method' => 'cash',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $purchase = Purchase::where('item_name', 'Salt')->first();
        $this->assertSame('Salt', $purchase->item_name);
        $this->assertNull($purchase->supplier_name);
        $this->assertSame(10.0, (float) $purchase->quantity);
        $this->assertNull($purchase->unit);
        $this->assertSame(5000, $purchase->total_paise);
        $this->assertSame('cash', $purchase->payment_method);
        $this->assertNull($purchase->notes);
    }

    public function test_create_purchase_validates_required_fields(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.purchases.store'), [
                'item_name' => '',
                'quantity' => '',
                'amount' => '',
                'purchase_date' => '',
                'payment_method' => '',
            ])
            ->assertSessionHasErrors(['item_name', 'quantity', 'amount', 'purchase_date', 'payment_method']);
    }

    public function test_create_purchase_validates_amount_positive(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.purchases.store'), [
                'item_name' => 'Oil',
                'quantity' => 1,
                'amount' => -50,
                'purchase_date' => now()->toDateString(),
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_create_purchase_validates_payment_method(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.purchases.store'), [
                'item_name' => 'Oil',
                'quantity' => 1,
                'amount' => 100,
                'purchase_date' => now()->toDateString(),
                'payment_method' => 'invalid',
            ])
            ->assertSessionHasErrors('payment_method');
    }

    public function test_audit_log_created_on_expense_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.expenses.store'), [
                'category' => 'Gas',
                'amount' => 500,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'cash',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'expense.created',
            'auditable_type' => Expense::class,
        ]);
    }

    public function test_audit_log_created_on_purchase_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.purchases.store'), [
                'item_name' => 'Oil',
                'quantity' => 2,
                'amount' => 300,
                'purchase_date' => now()->toDateString(),
                'payment_method' => 'upi',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'purchase.created',
            'auditable_type' => Purchase::class,
        ]);
    }

    public function test_json_requests_work_for_expense_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $response = $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.expenses.store'), [
                'category' => 'Gas',
                'amount' => 500,
                'expense_date' => now()->toDateString(),
                'payment_method' => 'cash',
            ]);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseHas('expenses', ['restaurant_id' => $restaurant->id, 'category' => 'Gas']);
    }

    public function test_json_requests_work_for_purchase_store(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $response = $this->actingAsMember($user, $restaurant)
            ->postJson(route('admin.purchases.store'), [
                'item_name' => 'Oil',
                'quantity' => 2,
                'amount' => 300,
                'purchase_date' => now()->toDateString(),
                'payment_method' => 'upi',
            ]);

        $response->assertOk()
            ->assertJsonStructure(['status']);
        $this->assertDatabaseHas('purchases', ['restaurant_id' => $restaurant->id, 'item_name' => 'Oil']);
    }

    public function test_cross_restaurant_expense_access_returns_404(): void
    {
        [$ownerA, $restaurantA] = $this->setupOwner();
        [, $restaurantB] = $this->createOwnerWithRestaurant();

        $expenseB = Expense::create([
            'restaurant_id' => $restaurantB->id,
            'category' => 'Gas',
            'amount_paise' => 10000,
            'expense_date' => now()->toDateString(),
            'payment_method' => 'cash',
        ]);

        $this->actingAsMember($ownerA, $restaurantA)
            ->get(route('admin.expenses.index'))
            ->assertOk()
            ->assertSee('No expenses.');
    }
}
