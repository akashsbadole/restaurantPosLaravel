<?php

namespace Tests\Feature;

use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_owner_can_create_and_seat_reservation_and_view_floor(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $table = $restaurant->diningTables()->create(['name' => 'T1', 'is_active' => true]);

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.reservations.store'), [
                'customer_name' => 'Asha',
                'phone' => '9990001111',
                'dining_table_id' => $table->id,
                'reserved_at' => now()->addHour()->format('Y-m-d H:i'),
                'party_size' => 4,
            ])
            ->assertRedirect();

        $reservation = Reservation::sole();
        $this->assertSame('booked', $reservation->status);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.tables.floor'))
            ->assertOk()
            ->assertSee('T1')
            ->assertSee('Reserved');

        $this->actingAsMember($user, $restaurant)
            ->post(route('admin.reservations.seat', $reservation))
            ->assertRedirect();

        $this->assertSame('seated', $reservation->fresh()->status);
    }
}
