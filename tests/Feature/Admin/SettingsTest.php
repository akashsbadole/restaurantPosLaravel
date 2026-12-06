<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class SettingsTest extends TestCase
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

    public function test_owner_can_view_settings_page(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Settings');
    }

    public function test_manager_can_view_settings_page(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.settings'))
            ->assertOk();
    }

    public function test_cashier_cannot_access_settings_page(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.settings'))
            ->assertForbidden();
    }

    public function test_waiter_cannot_access_settings_page(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.settings'))
            ->assertForbidden();
    }

    public function test_kitchen_cannot_access_settings_page(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);

        $this->actingAsMember($kitchen, $restaurant)
            ->get(route('admin.settings'))
            ->assertForbidden();
    }

    public function test_owner_can_update_restaurant_name(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => 'Updated Restaurant Name',
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('restaurants', [
            'id' => $restaurant->id,
            'name' => 'Updated Restaurant Name',
        ]);
    }

    public function test_owner_can_update_timezone(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'America/New_York',
                'currency' => 'USD',
                'tax_mode' => 'exclusive',
                'tax_rate' => 10,
                'tax_regime' => 'none',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('restaurants', [
            'id' => $restaurant->id,
            'timezone' => 'America/New_York',
            'currency' => 'USD',
            'tax_mode' => 'exclusive',
        ]);
    }

    public function test_owner_can_update_tax_settings(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'exclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_inter',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('restaurants', [
            'id' => $restaurant->id,
            'tax_mode' => 'exclusive',
        ]);
    }

    public function test_owner_can_update_gstin(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
                'gstin' => '29ABCDE1234F1Z5',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'gstin',
            'value' => '29ABCDE1234F1Z5',
        ]);
    }

    public function test_owner_can_update_upi_settings(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
                'upi_id' => 'restaurant@upi',
                'upi_name' => 'Test Restaurant',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'upi_id',
            'value' => 'restaurant@upi',
        ]);
    }

    public function test_owner_can_update_receipt_settings(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
                'receipt_address' => '123 Test Street, City',
                'receipt_phone' => '+91-9876543210',
                'receipt_footer' => 'Thank you for visiting!',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'receipt_address',
            'value' => '123 Test Street, City',
        ]);
    }

    public function test_owner_can_toggle_feature_flags(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
                'online_ordering_enabled' => true,
                'require_shift' => true,
                'recipe_deduction_enabled' => false,
                'low_stock_whatsapp_digest' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'online_ordering_enabled',
            'value' => '1',
        ]);
        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'require_shift',
            'value' => '1',
        ]);
        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'recipe_deduction_enabled',
            'value' => '0',
        ]);
    }

    public function test_owner_can_update_loyalty_settings(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
                'loyalty_points_per_100_paise' => 2,
                'loyalty_redeem_rate_paise' => 20,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'loyalty_points_per_100_paise',
            'value' => '2',
        ]);
        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'loyalty_redeem_rate_paise',
            'value' => '20',
        ]);
    }

    public function test_owner_can_update_delivery_fee(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
                'delivery_fee' => '50',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'restaurant_id' => $restaurant->id,
            'key' => 'delivery_fee_paise',
            'value' => '5000',
        ]);
    }

    public function test_validation_requires_restaurant_name(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
            ])
            ->assertSessionHasErrors('restaurant_name');
    }

    public function test_validation_requires_valid_timezone(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => '', // Empty string should fail required
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
            ])
            ->assertSessionHasErrors('timezone');
    }

    public function test_validation_requires_valid_currency(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INVALID',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
            ])
            ->assertSessionHasErrors('currency');
    }

    public function test_validation_requires_valid_tax_mode(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'invalid',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
            ])
            ->assertSessionHasErrors('tax_mode');
    }

    public function test_validation_requires_valid_tax_regime(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'invalid',
            ])
            ->assertSessionHasErrors('tax_regime');
    }

    public function test_validation_requires_valid_gstin_format(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => $restaurant->name,
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
                'gstin' => 'invalid-gstin',
            ])
            ->assertSessionHasErrors('gstin');
    }

    public function test_cross_tenant_settings_isolation(): void
    {
        [$owner1, $restaurant1] = $this->setupOwner();
        [$owner2, $restaurant2] = $this->setupOwner();

        $this->actingAsMember($owner1, $restaurant1)
            ->put(route('admin.settings.update'), [
                'restaurant_name' => 'Updated Restaurant 1',
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
            ]);

        $this->assertDatabaseHas('restaurants', [
            'id' => $restaurant1->id,
            'name' => 'Updated Restaurant 1',
        ]);

        $this->assertDatabaseHas('restaurants', [
            'id' => $restaurant2->id,
            'name' => $restaurant2->name,
        ]);

        $this->assertDatabaseMissing('restaurants', [
            'id' => $restaurant2->id,
            'name' => 'Updated Restaurant 1',
        ]);
    }

    public function test_settings_update_returns_json_for_api_requests(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $response = $this->actingAsMember($owner, $restaurant)
            ->putJson(route('admin.settings.update'), [
                'restaurant_name' => 'API Updated Name',
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'tax_mode' => 'inclusive',
                'tax_rate' => 18,
                'tax_regime' => 'gst_intra',
            ]);

        $response->assertOk()
            ->assertJson(['status' => 'Settings saved.']);
    }
}
