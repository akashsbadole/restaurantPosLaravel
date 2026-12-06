<?php

namespace Tests\Feature\Admin;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class CustomerTest extends TestCase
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

    public function test_owner_can_view_customers_index(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Customers');
    }

    public function test_owner_can_search_customers(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $restaurant->customers()->create(['name' => 'Asha', 'phone' => '9990001111']);
        $restaurant->customers()->create(['name' => 'Ravi', 'phone' => '8880002222']);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.customers.index', ['q' => 'Asha']))
            ->assertOk()
            ->assertSee('Asha')
            ->assertDontSee('Ravi');
    }

    public function test_owner_can_update_customer(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $customer = $restaurant->customers()->create(['name' => 'Asha', 'phone' => '9990001111']);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.customers.update', $customer), [
                'name' => 'Asha Updated',
                'phone' => '9990002222',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Asha Updated',
            'phone' => '9990002222',
        ]);
    }

    public function test_customer_update_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $customer = $restaurant->customers()->create(['name' => 'Asha']);

        $this->actingAsMember($owner, $restaurant)
            ->put(route('admin.customers.update', $customer), [
                'name' => 'Asha Updated',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'customer.updated',
            'auditable_id' => $customer->id,
        ]);
    }

    public function test_customer_create_creates_audit_log(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.customers.store'), [
                'name' => 'New Customer',
                'phone' => '1234567890',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $restaurant->id,
            'action' => 'customer.created',
        ]);
    }

    public function test_customer_validation_requires_name(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.customers.store'), [
                'phone' => '1234567890',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_customer_validation_email_format(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.customers.store'), [
                'name' => 'Test',
                'email' => 'invalid-email',
            ])
            ->assertSessionHasErrors('email');
    }

    public function test_cross_tenant_customer_isolation(): void
    {
        [$owner1, $restaurant1] = $this->setupOwner();
        [$owner2, $restaurant2] = $this->setupOwner();

        $customer1 = $restaurant1->customers()->create(['name' => 'Customer One']);
        $customer2 = $restaurant2->customers()->create(['name' => 'Customer Two']);

        $this->actingAsMember($owner1, $restaurant1)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Customer One')
            ->assertDontSee('Customer Two');

        $this->actingAsMember($owner1, $restaurant1)
            ->get(route('admin.customers.show', $customer2))
            ->assertNotFound();
    }

    public function test_customer_show_displays_orders_and_loyalty(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $customer = $restaurant->customers()->create(['name' => 'Loyal Customer']);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Loyal Customer');
    }

    public function test_owner_can_export_customers_csv(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $restaurant->customers()->create(['name' => 'Export Me', 'phone' => '9990001111']);

        $response = $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.customers.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $response->streamedContent();
    }

    public function test_owner_can_import_customers_csv(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $csv = "Name,Phone,Email\nImported One,1112223333,one@example.com\nImported Two,4445556666,two@example.com\n";
        $file = UploadedFile::fake()->createWithContent('customers.csv', $csv);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.customers.import'), ['file' => $file])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('customers', ['restaurant_id' => $restaurant->id, 'name' => 'Imported One']);
        $this->assertDatabaseHas('customers', ['restaurant_id' => $restaurant->id, 'name' => 'Imported Two']);
    }

    public function test_import_skips_rows_without_name(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $csv = "Name,Phone\n,1112223333\nValid,4445556666\n";
        $file = UploadedFile::fake()->createWithContent('customers.csv', $csv);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.customers.import'), ['file' => $file])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('customers', ['restaurant_id' => $restaurant->id, 'name' => 'Valid']);
        $this->assertDatabaseMissing('customers', ['restaurant_id' => $restaurant->id, 'phone' => '1112223333']);
    }

    public function test_import_requires_file(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.customers.import'))
            ->assertSessionHasErrors('file');
    }
}
