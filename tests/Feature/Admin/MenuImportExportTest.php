<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class MenuImportExportTest extends TestCase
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

    public function test_owner_can_export_menu_items_csv(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $restaurant->menuItems()->create(['name' => 'Paneer Tikka', 'price_paise' => 25000]);

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.menu.items.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_owner_can_import_menu_items_csv(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $category = $restaurant->menuCategories()->create(['name' => 'Starters']);

        $csv = "Name,Description,Price,Category,Available,Sold Out\nSpring Roll,Crispy,120.50,Starters,1,0\nNaan,,40,Uncategorized,1,0\n";
        $file = UploadedFile::fake()->createWithContent('items.csv', $csv);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.menu.items.import'), ['file' => $file])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('menu_items', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Spring Roll',
            'price_paise' => 12050,
            'category_id' => $category->id,
        ]);
        $this->assertDatabaseHas('menu_items', [
            'restaurant_id' => $restaurant->id,
            'name' => 'Naan',
            'price_paise' => 4000,
            'category_id' => null,
        ]);
    }

    public function test_import_skips_rows_without_name_or_price(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $csv = "Name,Description,Price\n,Desc,100\nNoPrice,,notanumber\nValid,,50\n";
        $file = UploadedFile::fake()->createWithContent('items.csv', $csv);

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.menu.items.import'), ['file' => $file])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('menu_items', ['restaurant_id' => $restaurant->id, 'name' => 'Valid']);
        $this->assertSame(1, $restaurant->menuItems()->count());
    }

    public function test_import_requires_file(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.menu.items.import'))
            ->assertSessionHasErrors('file');
    }

    public function test_non_manager_cannot_import(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $member = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $file = UploadedFile::fake()->createWithContent('items.csv', "Name,Price\nX,10\n");

        $this->actingAsMember($member, $restaurant)
            ->post(route('admin.menu.items.import'), ['file' => $file])
            ->assertForbidden();
    }
}
