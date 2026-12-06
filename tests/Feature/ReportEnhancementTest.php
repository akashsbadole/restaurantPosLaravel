<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class ReportEnhancementTest extends TestCase
{
    use InteractsWithRestaurants;
    use RefreshDatabase;

    public function test_reports_index_shows_heatmap_and_staff(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'code' => '#00001',
            'type' => 'dine_in',
            'status' => 'completed',
            'subtotal_paise' => 10000,
            'tax_paise' => 0,
            'total_paise' => 10000,
            'paid_paise' => 10000,
            'due_paise' => 0,
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'created_by' => $user->id,
        ]);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Sales by hour')
            ->assertSee('Staff performance');
    }

    public function test_gstr_export_returns_csv(): void
    {
        $this->seedPlans();
        [$user, $restaurant] = $this->createOwnerWithRestaurant();
        $restaurant->setSetting('gstin', '27ABCDE1234F1Z5');
        Order::query()->create([
            'restaurant_id' => $restaurant->id,
            'code' => '#00002',
            'invoice_no' => 'INV-2026-000002',
            'type' => 'dine_in',
            'status' => 'completed',
            'subtotal_paise' => 10000,
            'tax_paise' => 500,
            'total_paise' => 10500,
            'cgst_paise' => 250,
            'sgst_paise' => 250,
            'tax_regime' => 'gst_intra',
            'paid_paise' => 10500,
            'due_paise' => 0,
            'payment_method' => 'upi',
            'payment_status' => 'paid',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAsMember($user, $restaurant)->get(route('admin.reports.gstr'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
    }
}
