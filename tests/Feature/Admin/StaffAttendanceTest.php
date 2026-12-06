<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\StaffAttendance;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class StaffAttendanceTest extends TestCase
{
    use InteractsWithRestaurants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPlans();
    }

    public function test_owner_can_view_attendance_page(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.staff.attendance'))
            ->assertOk()
            ->assertSee('Attendance');
    }

    public function test_manager_can_view_attendance_page(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.staff.attendance'))
            ->assertOk();
    }

    public function test_cashier_can_view_own_attendance(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.staff.attendance'))
            ->assertOk();
    }

    public function test_waiter_can_view_own_attendance(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.staff.attendance'))
            ->assertOk();
    }

    public function test_kitchen_staff_can_view_own_attendance(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);

        $this->actingAsMember($kitchen, $restaurant)
            ->get(route('admin.staff.attendance'))
            ->assertOk();
    }

    public function test_owner_can_mark_attendance_for_all_staff(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $date = now()->toDateString();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $date,
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                        'clock_in' => '09:00',
                        'clock_out' => '18:00',
                        'notes' => 'On time',
                    ],
                    $waiter->id => [
                        'status' => 'late',
                        'clock_in' => '09:30',
                        'notes' => 'Traffic',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.staff.attendance', ['date' => $date]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('staff_attendances', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $cashier->id,
            'attendance_date' => $date.' 00:00:00',
            'status' => 'present',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
        ]);

        $this->assertDatabaseHas('staff_attendances', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $waiter->id,
            'attendance_date' => $date.' 00:00:00',
            'status' => 'late',
        ]);
    }

    public function test_manager_can_mark_attendance_for_all_staff(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $date = now()->toDateString();

        $this->actingAsMember($manager, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $date,
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                        'clock_in' => '09:00',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('staff_attendances', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $cashier->id,
            'attendance_date' => $date.' 00:00:00',
            'status' => 'present',
        ]);
    }

    public function test_cashier_can_only_mark_own_attendance(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $date = now()->toDateString();

        $this->actingAsMember($cashier, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $date,
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                    ],
                    $waiter->id => [
                        'status' => 'absent',
                    ],
                ],
            ])
            ->assertStatus(403);
    }

    public function test_waiter_can_only_mark_own_attendance(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $date = now()->toDateString();

        $this->actingAsMember($waiter, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $date,
                'attendance' => [
                    $waiter->id => [
                        'status' => 'present',
                    ],
                    $cashier->id => [
                        'status' => 'absent',
                    ],
                ],
            ])
            ->assertStatus(403);
    }

    public function test_kitchen_staff_can_only_mark_own_attendance(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $date = now()->toDateString();

        $this->actingAsMember($kitchen, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $date,
                'attendance' => [
                    $kitchen->id => [
                        'status' => 'present',
                    ],
                    $cashier->id => [
                        'status' => 'absent',
                    ],
                ],
            ])
            ->assertStatus(403);
    }

    public function test_attendance_validation_requires_date(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                    ],
                ],
            ])
            ->assertSessionHasErrors('date');
    }

    public function test_attendance_validation_requires_attendance_array(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('attendance');
    }

    public function test_attendance_validation_status_must_be_valid(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => now()->toDateString(),
                'attendance' => [
                    $cashier->id => [
                        'status' => 'invalid_status',
                    ],
                ],
            ])
            ->assertSessionHasErrors('attendance.*.status');
    }

    public function test_attendance_validation_clock_in_format(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => now()->toDateString(),
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                        'clock_in' => 'invalid_time',
                    ],
                ],
            ])
            ->assertSessionHasErrors('attendance.*.clock_in');
    }

    public function test_attendance_validation_clock_out_format(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => now()->toDateString(),
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                        'clock_out' => 'invalid_time',
                    ],
                ],
            ])
            ->assertSessionHasErrors('attendance.*.clock_out');
    }

    public function test_attendance_validation_notes_max_length(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => now()->toDateString(),
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                        'notes' => str_repeat('a', 501),
                    ],
                ],
            ])
            ->assertSessionHasErrors('attendance.*.notes');
    }

    public function test_cannot_mark_attendance_for_user_not_in_restaurant(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        [, $otherRestaurant] = $this->createOwnerWithRestaurant();
        $otherUser = $this->attachMember($otherRestaurant, RestaurantRole::Cashier);

        $date = now()->toDateString();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $date,
                'attendance' => [
                    $otherUser->id => [
                        'status' => 'present',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('staff_attendances', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $otherUser->id,
        ]);
    }

    public function test_cross_restaurant_attendance_isolation(): void
    {
        [$ownerA, $restaurantA] = $this->createOwnerWithRestaurant();
        [, $restaurantB] = $this->createOwnerWithRestaurant();
        $cashierB = $this->attachMember($restaurantB, RestaurantRole::Cashier);

        $date = now()->toDateString();
        StaffAttendance::create([
            'restaurant_id' => $restaurantB->id,
            'user_id' => $cashierB->id,
            'attendance_date' => $date.' 00:00:00',
            'status' => 'present',
            'marked_by' => $cashierB->id,
        ]);

        $this->actingAsMember($ownerA, $restaurantA)
            ->get(route('admin.staff.attendance', ['date' => $date]))
            ->assertOk()
            ->assertDontSee($cashierB->name);
    }

    public function test_update_attendance_overwrites_existing(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $date = '2026-01-15';
        // First, create attendance directly in DB with the same format as controller
        \DB::table('staff_attendances')->insert([
            'restaurant_id' => $restaurant->id,
            'user_id' => $cashier->id,
            'attendance_date' => $date,
            'status' => 'absent',
            'marked_by' => $owner->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Now update it via controller
        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => '2026-01-15',
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                        'clock_in' => '10:00',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('staff_attendances', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $cashier->id,
            'attendance_date' => $date,
            'status' => 'present',
            'clock_in' => '10:00',
        ]);
    }

    public function test_attendance_view_filters_by_date(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $date1 = '2026-01-15';
        $date2 = '2026-01-16';

        StaffAttendance::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $cashier->id,
            'attendance_date' => $date1,
            'status' => 'present',
            'marked_by' => $owner->id,
        ]);

        StaffAttendance::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $cashier->id,
            'attendance_date' => $date2,
            'status' => 'absent',
            'marked_by' => $owner->id,
        ]);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.staff.attendance', ['date' => $date1]))
            ->assertOk()
            ->assertSee('present')
            ->assertSee('selected')
            ->assertDontSee('absent selected');
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $this->get(route('admin.staff.attendance'))
            ->assertRedirect(route('login'));
    }

    public function test_can_mark_attendance_for_past_date(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $pastDate = Carbon::yesterday()->toDateString();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $pastDate,
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('staff_attendances', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $cashier->id,
            'attendance_date' => $pastDate.' 00:00:00',
            'status' => 'present',
        ]);
    }

    public function test_can_mark_attendance_for_future_date(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $futureDate = Carbon::tomorrow()->toDateString();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $futureDate,
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('staff_attendances', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $cashier->id,
            'attendance_date' => $futureDate.' 00:00:00',
            'status' => 'present',
        ]);
    }

    public function test_attendance_marked_by_is_set_to_current_user(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $date = now()->toDateString();

        $this->actingAsMember($manager, $restaurant)
            ->post(route('admin.staff.attendance.store'), [
                'date' => $date,
                'attendance' => [
                    $cashier->id => [
                        'status' => 'present',
                    ],
                ],
            ])
            ->assertRedirect();

        $attendance = StaffAttendance::where('restaurant_id', $restaurant->id)
            ->where('user_id', $cashier->id)
            ->where('attendance_date', $date.' 00:00:00')
            ->first();

        $this->assertEquals($manager->id, $attendance->marked_by);
    }

    public function test_view_attendance_shows_all_status_options(): void
    {
        [$owner, $restaurant] = $this->createOwnerWithRestaurant();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.staff.attendance'))
            ->assertOk()
            ->assertSee('present')
            ->assertSee('absent')
            ->assertSee('late')
            ->assertSee('half_day');
    }
}
