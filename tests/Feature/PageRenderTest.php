<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Plan;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class PageRenderTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_admin_stub_pages_render(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        foreach (['admin.menu.index', 'admin.orders.index', 'admin.reports.index', 'admin.inventory.index', 'admin.qr-menu.index'] as $route) {
            $this->actingAsMember($user, $restaurant)
                ->get(route($route))
                ->assertOk();
        }
    }

    public function test_dashboard_shows_widgets_and_quick_actions(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->menuItems()->create(['name' => 'Pizza', 'price_paise' => 30000]);

        $this->actingAsMember($user, $restaurant)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($restaurant->name)
            ->assertSee('revenue')
            ->assertSee('gross sales today')
            ->assertSee('Menu items')
            ->assertSee('Recent orders')
            ->assertSee('Quick actions')
            ->assertSee('Reports')
            ->assertSee('View all orders');
    }

    public function test_qr_code_image_endpoint_returns_svg(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.qr-menu.qr', '1'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_platform_pages_render(): void
    {
        $this->seedPlans();
        $admin = User::factory()->create(['is_platform_admin' => true]);
        Restaurant::factory()->count(2)->create();

        foreach (['platform.restaurants.index', 'platform.subscriptions.index', 'platform.plans.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }

    public function test_billing_fake_pay_and_result_pages_render(): void
    {
        $this->seedPlans();
        config(['billing.gateway' => 'fake']);
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $pro = Plan::where('code', Plan::SINGLE)->firstOrFail();

        $this->actingAsMember($user, $restaurant)->post(route('billing.checkout'), [
            'plan_id' => $pro->id,
        ]);

        $payment = Payment::sole();

        $this->actingAsMember($user, $restaurant)
            ->get(route('billing.fake-pay', $payment->reference))
            ->assertOk();

        $this->actingAsMember($user, $restaurant)
            ->get(route('billing.result', $payment->reference))
            ->assertOk();
    }
}
