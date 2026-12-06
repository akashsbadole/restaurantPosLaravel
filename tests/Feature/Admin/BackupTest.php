<?php

namespace Tests\Feature\Admin;

use App\Enums\RestaurantRole;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Support\InteractsWithRestaurants;
use Tests\TestCase;

class BackupTest extends TestCase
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

    public function test_owner_can_view_backups_page(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.backups.index'))
            ->assertOk()
            ->assertSee('Database backups');
    }

    public function test_owner_can_create_backup(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->post(route('admin.backups.create'))
            ->assertRedirect()
            ->assertSessionHas('status');

        $dir = storage_path('app/backups');
        $this->assertTrue(is_dir($dir));
        $this->assertNotEmpty(File::files($dir));
    }

    public function test_owner_can_download_backup(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        $name = 'backup-test-'.now()->format('Ymd-His').'.sqlite';
        File::put($dir.DIRECTORY_SEPARATOR.$name, 'dummy');

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.backups.download', $name))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename='.$name);

        File::delete($dir.DIRECTORY_SEPARATOR.$name);
    }

    public function test_download_rejects_path_traversal(): void
    {
        [$owner, $restaurant] = $this->setupOwner();

        $this->actingAsMember($owner, $restaurant)
            ->get(route('admin.backups.download', '..'.DIRECTORY_SEPARATOR.'..'.DIRECTORY_SEPARATOR.'.env'))
            ->assertNotFound();
    }

    public function test_non_manager_cannot_access_backups(): void
    {
        [$owner, $restaurant] = $this->setupOwner();
        $member = $this->attachMember($restaurant, RestaurantRole::Cashier);

        $this->actingAsMember($member, $restaurant)
            ->get(route('admin.backups.index'))
            ->assertForbidden();
    }
}
