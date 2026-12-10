<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Notifications\DuePaymentReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class DueReminderTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_command_sends_reminder_for_due_orders(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('whatsapp_number', '9876543210');

        $customer = $restaurant->customers()->create([
            'name' => 'Rahul',
            'phone' => '9999999999',
            'language' => 'mr',
        ]);

        $order = Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'customer_id' => $customer->id,
            'code' => '#00001',
            'type' => 'takeaway',
            'status' => 'completed',
            'subtotal_paise' => 10000,
            'total_paise' => 10000,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'paid_paise' => 4000,
            'due_paise' => 6000,
        ]);

        Notification::fake();

        $this->artisan('due:remind')->assertSuccessful();

        Notification::assertSentTo($user, DuePaymentReminder::class, function ($notification) use ($order) {
            return $notification->reminders[0]['orders'][0]->id === $order->id
                && str_contains($notification->reminders[0]['message'], 'रक्कम');
        });

        $this->assertNotNull($order->refresh()->whatsapp_reminded_at);
    }

    public function test_command_skips_recently_reminded_orders(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('whatsapp_number', '9876543210');

        $customer = $restaurant->customers()->create([
            'name' => 'Rahul',
            'phone' => '9999999999',
            'language' => 'en',
        ]);

        Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'customer_id' => $customer->id,
            'code' => '#00001',
            'type' => 'takeaway',
            'status' => 'completed',
            'total_paise' => 10000,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'paid_paise' => 4000,
            'due_paise' => 6000,
            'whatsapp_reminded_at' => now(),
        ]);

        Notification::fake();

        $this->artisan('due:remind')->assertSuccessful();

        Notification::assertNotSentTo($user, DuePaymentReminder::class);
    }

    public function test_command_skips_customer_without_phone_and_restaurant_without_whatsapp(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $customer = $restaurant->customers()->create([
            'name' => 'Rahul',
            'phone' => null,
            'language' => 'en',
        ]);

        Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'customer_id' => $customer->id,
            'code' => '#00001',
            'type' => 'takeaway',
            'status' => 'completed',
            'total_paise' => 10000,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'paid_paise' => 4000,
            'due_paise' => 6000,
        ]);

        Notification::fake();

        $this->artisan('due:remind')->assertSuccessful();

        Notification::assertNotSentTo($user, DuePaymentReminder::class);
    }

    public function test_manual_remind_builds_wa_link_and_marks_reminded(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('whatsapp_number', '9876543210');

        $customer = $restaurant->customers()->create([
            'name' => 'Rahul',
            'phone' => '9999999999',
            'language' => 'hi',
        ]);

        $order = Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'customer_id' => $customer->id,
            'code' => '#00001',
            'type' => 'takeaway',
            'status' => 'completed',
            'total_paise' => 10000,
            'payment_method' => 'cash',
            'payment_status' => 'partial',
            'paid_paise' => 4000,
            'due_paise' => 6000,
        ]);

        $response = $this->actingAsMember($user, $restaurant)
            ->post(route('admin.customers.remind', $customer));

        $response->assertRedirect();

        $this->assertNotNull($order->refresh()->whatsapp_reminded_at);
    }
}
