<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\AuditLog;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class AuditLogTest extends TestCase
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

    private function createAuditLog(Restaurant $restaurant, User $user, array $attributes = []): AuditLog
    {
        $branch = $restaurant->defaultBranch() ?? $restaurant->branches()->first();

        return AuditLog::create(array_merge([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch?->id,
            'user_id' => $user->id,
            'action' => 'test.action',
            'description' => 'Test description',
            'old_values' => null,
            'new_values' => null,
            'ip_address' => '127.0.0.1',
        ], $attributes));
    }

    public function test_owner_can_view_audit_logs(): void
    {
        [$user, $restaurant] = $this->setupOwner();
        for ($i = 0; $i < 5; $i++) {
            $this->createAuditLog($restaurant, $user, [
                'action' => 'test.action',
                'description' => 'Log entry '.$i,
            ]);
        }

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Audit Logs')
            ->assertSee('Log entry 0');
    }

    public function test_manager_can_view_audit_logs(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->actingAsMember($manager, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->assertOk();
    }

    public function test_cashier_cannot_access_audit_logs(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $cashier = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($cashier, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }

    public function test_waiter_cannot_access_audit_logs(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $waiter = $this->attachMember($restaurant, RestaurantRole::Waiter);

        $this->actingAsMember($waiter, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }

    public function test_kitchen_cannot_access_audit_logs(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $kitchen = $this->attachMember($restaurant, RestaurantRole::Kitchen);

        $this->actingAsMember($kitchen, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }

    public function test_audit_logs_paginated(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        for ($i = 0; $i < 15; $i++) {
            $this->createAuditLog($restaurant, $user, [
                'description' => 'Log entry '.$i,
            ]);
        }

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Log entry 14')
            ->assertSee('Log entry 5')
            ->assertDontSee('Log entry 0');
    }

    public function test_audit_logs_ordered_by_latest(): void
    {
        [$user, $restaurant] = $this->setupOwner();

        $first = $this->createAuditLog($restaurant, $user, [
            'action' => 'test.first',
            'description' => 'First log',
        ]);

        $second = $this->createAuditLog($restaurant, $user, [
            'action' => 'test.second',
            'description' => 'Second log',
        ]);

        $this->actingAsMember($user, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->assertOk();

        $content = $this->actingAsMember($user, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->getContent();

        $firstPos = strpos($content, 'First log');
        $secondPos = strpos($content, 'Second log');

        $this->assertLessThan($firstPos, $secondPos);
    }

    public function test_audit_logs_show_user_name(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $manager = $this->attachMember($restaurant, RestaurantRole::Manager);

        $this->createAuditLog($restaurant, $manager, [
            'action' => 'test.action',
            'description' => 'Manager action',
        ]);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee($manager->name);
    }

    public function test_cross_tenant_audit_log_isolation(): void
    {
        [$owner1, $restaurant1] = $this->setupOwner();
        [$owner2, $restaurant2] = $this->setupOwner();

        for ($i = 0; $i < 3; $i++) {
            $this->createAuditLog($restaurant1, $owner1, [
                'action' => 'restaurant1.action',
                'description' => 'Restaurant 1 log',
            ]);
        }

        for ($i = 0; $i < 2; $i++) {
            $this->createAuditLog($restaurant2, $owner2, [
                'action' => 'restaurant2.action',
                'description' => 'Restaurant 2 log',
            ]);
        }

        $this->actingAsMember($owner1, $restaurant1)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertSee('Restaurant 1 log')
            ->assertDontSee('Restaurant 2 log');
    }

    public function test_audit_log_stores_old_and_new_values(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $auditLog = $this->createAuditLog($restaurant, $owner, [
            'action' => 'test.update',
            'description' => 'Test update',
            'old_values' => ['name' => 'Old Name'],
            'new_values' => ['name' => 'New Name'],
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $auditLog->id,
            'action' => 'test.update',
            'description' => 'Test update',
            'old_values' => json_encode(['name' => 'Old Name']),
            'new_values' => json_encode(['name' => 'New Name']),
        ]);
    }

    public function test_audit_log_stores_auditable_reference(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $auditLog = $this->createAuditLog($restaurant, $owner, [
            'action' => 'test.action',
            'description' => 'Test action on restaurant',
            'auditable_type' => get_class($restaurant),
            'auditable_id' => $restaurant->id,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $auditLog->id,
            'auditable_type' => get_class($restaurant),
            'auditable_id' => $restaurant->id,
        ]);
    }

    public function test_audit_log_stores_ip_address(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $auditLog = $this->createAuditLog($restaurant, $owner, [
            'action' => 'test.action',
            'description' => 'Test action',
            'ip_address' => '192.168.1.1',
        ]);

        $this->assertNotNull($auditLog->ip_address);
        $this->assertEquals('192.168.1.1', $auditLog->ip_address);
    }

    public function test_audit_log_can_be_created_without_auditable(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $auditLog = $this->createAuditLog($restaurant, $owner, [
            'action' => 'system.action',
            'description' => 'System action',
            'auditable_type' => null,
            'auditable_id' => null,
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $auditLog->id,
            'action' => 'system.action',
            'description' => 'System action',
            'auditable_type' => null,
            'auditable_id' => null,
        ]);
    }

    public function test_audit_log_can_be_created_without_user(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $branch = $restaurant->defaultBranch() ?? $restaurant->branches()->first();
        $auditLog = AuditLog::create([
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch?->id,
            'user_id' => null,
            'action' => 'system.cron',
            'description' => 'Cron job ran',
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $auditLog->id,
            'action' => 'system.cron',
            'description' => 'Cron job ran',
            'user_id' => null,
        ]);
    }

    public function test_audit_log_records_restaurant_and_branch(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $branch = $restaurant->defaultBranch() ?? $restaurant->branches()->first();

        $auditLog = $this->createAuditLog($restaurant, $owner, [
            'action' => 'test.action',
            'description' => 'Test with branch',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'id' => $auditLog->id,
            'restaurant_id' => $restaurant->id,
            'branch_id' => $branch?->id,
        ]);
    }
}
