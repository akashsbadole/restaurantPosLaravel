<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\MenuItem;
use App\Notifications\LowStockDigest;
use App\Support\WhatsApp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class WhatsAppDigestTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_whatsapp_link_builds_wa_me_url(): void
    {
        $url = WhatsApp::link('+91 98765 43210', 'Order #00001 total ₹250');

        $this->assertStringStartsWith('https://wa.me/919876543210?text=', $url);
        $this->assertStringContainsString('Order', $url);
    }

    public function test_low_stock_digest_notifies_owner(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('whatsapp_number', '9876543210');
        $restaurant->setSetting('low_stock_whatsapp_digest', '1');

        $item = MenuItem::query()->create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Samosa',
            'price_paise' => 5000,
            'is_available' => true,
        ]);
        Inventory::query()->create([
            'restaurant_id' => $restaurant->id,
            'menu_item_id' => $item->id,
            'quantity' => 2,
            'reorder_point' => 5,
            'status' => 'low_stock',
        ]);

        Notification::fake();

        $this->artisan('low-stock:digest')->assertSuccessful();

        Notification::assertSentTo($user, LowStockDigest::class);
    }
}
