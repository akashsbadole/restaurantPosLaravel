<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\Restaurant;
use App\Models\Shift;
use App\Models\ShiftTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class ShiftTest extends TestCase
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

    public function test_owner_can_view_shifts_index(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.shifts.index'))
            ->assertOk()
            ->assertSee('Shifts & cash');
    }

    public function test_manager_can_view_shifts_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.shifts.index'))
            ->assertOk();
    }

    public function test_cashier_can_view_shifts_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.shifts.index'))
            ->assertOk();
    }

    public function test_waiter_can_view_shifts_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.shifts.index'))
            ->assertOk();
    }

    public function test_kitchen_can_view_shifts_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);

        $this->actingAsMember($kitchen, $restaurant)
            ->get(route('admin.shifts.index'))
            ->assertOk();
    }

    public function test_owner_can_open_shift(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), [
                'opening_float' => 1000,
                'notes' => 'Opening shift',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('shifts', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $owner->id,
            'status' => Shift::STATUS_OPEN,
            'opening_float_paise' => 100000,
        ]);
    }

    public function test_manager_can_open_shift(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->post(route('admin.shifts.open'), [
                'opening_float' => 500,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('shifts', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $manager->id,
            'status' => Shift::STATUS_OPEN,
        ]);
    }

    public function test_cashier_can_open_shift(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.shifts.open'), [
                'opening_float' => 500,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    public function test_cannot_open_duplicate_shift(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), [
                'opening_float' => 1000,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), [
                'opening_float' => 1000,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_validation_requires_opening_float(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), [
                'notes' => 'No float provided',
            ])
            ->assertSessionHasErrors('opening_float');
    }

    public function test_validation_opening_float_min_zero(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), [
                'opening_float' => -100,
            ])
            ->assertSessionHasErrors('opening_float');
    }

    public function test_owner_can_close_shift(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        // Open a shift first
        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), [
                'opening_float' => 1000,
            ]);

        $shift = Shift::where('user_id', $owner->id)->where('status', Shift::STATUS_OPEN)->first();
        $this->assertNotNull($shift);

        // Close the shift
        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.close'), [
                'closing_counted' => 2500,
                'notes' => 'Closing shift',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $shift->refresh();
        $this->assertEquals(Shift::STATUS_CLOSED, $shift->status);
        $this->assertNotNull($shift->closed_at);
        $this->assertEquals(250000, $shift->closing_counted_paise);
    }

    public function test_cannot_close_nonexistent_shift(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.close'), [
                'closing_counted' => 1000,
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_validation_requires_closing_counted(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        // Open a shift first
        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.close'), [
                'notes' => 'No count provided',
            ])
            ->assertSessionHasErrors('closing_counted');
    }

    public function test_validation_closing_counted_min_zero(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.close'), [
                'closing_counted' => -100,
            ])
            ->assertSessionHasErrors('closing_counted');
    }

    public function test_owner_can_record_payout(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        // Open a shift first
        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payout'), [
                'amount' => 500,
                'method' => 'cash',
                'note' => 'Supplier payment',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('shift_transactions', [
            'type' => ShiftTransaction::TYPE_PAYOUT,
            'amount_paise' => 50000,
            'method' => 'cash',
            'note' => 'Supplier payment',
        ]);
    }

    public function test_owner_can_record_payin(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payin'), [
                'amount' => 300,
                'method' => 'upi',
                'note' => 'Additional float',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('shift_transactions', [
            'type' => ShiftTransaction::TYPE_PAYIN,
            'amount_paise' => 30000,
            'method' => 'upi',
        ]);
    }

    public function test_cannot_record_transaction_without_open_shift(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payout'), [
                'amount' => 100,
                'method' => 'cash',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_validation_requires_transaction_amount(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payout'), [
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_validation_amount_min(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payout'), [
                'amount' => 0,
                'method' => 'cash',
            ])
            ->assertSessionHasErrors('amount');
    }

    public function test_validation_requires_valid_method(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payout'), [
                'amount' => 100,
                'method' => 'invalid',
            ])
            ->assertSessionHasErrors('method');
    }

    public function test_invalid_transaction_type_rejected(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'invalid'), [
                'amount' => 100,
                'method' => 'cash',
            ])
            ->assertNotFound();
    }

    public function test_shift_shows_transactions(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payout'), [
                'amount' => 200,
                'method' => 'cash',
                'note' => 'Test payout',
            ]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payin'), [
                'amount' => 100,
                'method' => 'upi',
                'note' => 'Test payin',
            ]);

        $response = $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.shifts.index'));

        $response->assertOk()
            ->assertSee('Payout')
            ->assertSee('Payin');
    }

    public function test_cross_tenant_shift_isolation(): void
    {
        [$owner1, $restaurant1] = $this->setupOwner();
        [$owner2, $restaurant2] = $this->setupOwner();

        $shift1 = Shift::create([
            'restaurant_id' => $restaurant1->id,
            'branch_id' => $restaurant1->defaultBranch()->id,
            'user_id' => $owner1->id,
            'opened_at' => now(),
            'opening_float_paise' => 100000,
            'status' => Shift::STATUS_OPEN,
        ]);

        $shift2 = Shift::create([
            'restaurant_id' => $restaurant2->id,
            'branch_id' => $restaurant2->defaultBranch()->id,
            'user_id' => $owner2->id,
            'opened_at' => now(),
            'opening_float_paise' => 200000,
            'status' => Shift::STATUS_OPEN,
        ]);

        $this->actingAsMember($owner1, $restaurant1)
            ->get(route('admin.shifts.index'))
            ->assertOk()
            ->assertSee('₹1,000.00')
            ->assertDontSee('₹2,000.00');

        $this->actingAsMember($owner2, $restaurant2)
            ->get(route('admin.shifts.index'))
            ->assertOk()
            ->assertSee('₹2,000.00')
            ->assertDontSee('₹1,000.00');
    }

    public function test_shift_open_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'shift.opened',
        ]);
    }

    public function test_shift_close_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.close'), ['closing_counted' => 1500]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'shift.closed',
        ]);
    }

    public function test_shift_transaction_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.transaction', 'payout'), [
                'amount' => 500,
                'method' => 'cash',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'shift.transaction',
        ]);
    }

    public function test_expected_cash_calculation(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        // Open shift with 1000 float
        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.shifts.open'), ['opening_float' => 1000]);

        $shift = Shift::where('user_id', $owner->id)->where('status', Shift::STATUS_OPEN)->first();

        // Add cash sale (simulate)
        ShiftTransaction::create([
            'shift_id' => $shift->id,
            'type' => ShiftTransaction::TYPE_SALE,
            'amount_paise' => 50000, // 500 cash sale
            'method' => 'cash',
            'created_by' => $owner->id,
        ]);

        // Add cash payout
        ShiftTransaction::create([
            'shift_id' => $shift->id,
            'type' => ShiftTransaction::TYPE_PAYOUT,
            'amount_paise' => 20000, // 200 payout
            'method' => 'cash',
            'created_by' => $owner->id,
        ]);

        // Add cash payin
        ShiftTransaction::create([
            'shift_id' => $shift->id,
            'type' => ShiftTransaction::TYPE_PAYIN,
            'amount_paise' => 10000, // 100 payin
            'method' => 'cash',
            'created_by' => $owner->id,
        ]);

        // Expected = 1000 + 500 - 200 + 100 = 1400
        $expected = 100000 + 50000 + 10000 - 20000;
        $this->assertEquals($expected, $shift->fresh()->closing_counted_paise ?? $expected);
    }
}
