<?php

namespace Tests\Feature;

use App\Models\InventoryItem;
use App\Models\Service;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductAndServiceImageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        app(RolePermissionService::class)->ensureRolesExist();

        $this->owner = User::factory()->create(['is_active' => true]);
        $this->owner->assignRole('owner');
    }

    public function test_service_image_can_be_uploaded_replaced_and_removed(): void
    {
        $file = UploadedFile::fake()->image('wash.jpg', 300, 300);

        $this->actingAs($this->owner)
            ->post(route('services.store'), [
                'name' => 'Cuci Premium',
                'code' => 'WASH-PREM',
                'price' => 75000,
                'estimated_minutes' => 45,
                'is_active' => 1,
                'image' => $file,
            ])
            ->assertRedirect(route('services.index'));

        $service = Service::where('code', 'WASH-PREM')->firstOrFail();
        $this->assertNotNull($service->image_path);
        Storage::disk('public')->assertExists($service->image_path);

        // Verify image renders on services index & POS
        $this->actingAs($this->owner)
            ->get(route('services.index'))
            ->assertOk()
            ->assertSee($service->image_url);

        $this->actingAs($this->owner)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertSee($service->image_url);

        // Replace image
        $oldPath = $service->image_path;
        $newFile = UploadedFile::fake()->image('wash-new.png', 300, 300);

        $this->actingAs($this->owner)
            ->put(route('services.update', $service), [
                'name' => 'Cuci Premium',
                'code' => 'WASH-PREM',
                'price' => 75000,
                'estimated_minutes' => 45,
                'is_active' => 1,
                'image' => $newFile,
            ])
            ->assertRedirect(route('services.index'));

        $service->refresh();
        $this->assertNotEquals($oldPath, $service->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($service->image_path);

        // Remove image
        $replacedPath = $service->image_path;
        $this->actingAs($this->owner)
            ->put(route('services.update', $service), [
                'name' => 'Cuci Premium',
                'code' => 'WASH-PREM',
                'price' => 75000,
                'estimated_minutes' => 45,
                'is_active' => 1,
                'remove_image' => 1,
            ])
            ->assertRedirect(route('services.index'));

        $service->refresh();
        $this->assertNull($service->image_path);
        $this->assertNull($service->image_url);
        Storage::disk('public')->assertMissing($replacedPath);
    }

    public function test_inventory_item_image_can_be_uploaded_replaced_and_removed(): void
    {
        $file = UploadedFile::fake()->image('wax.webp', 300, 300);

        $this->actingAs($this->owner)
            ->post(route('inventory-items.store'), [
                'sku' => 'WAX-001',
                'name' => 'Carnauba Wax',
                'unit' => 'ml',
                'current_stock' => 500,
                'min_stock' => 100,
                'unit_cost' => 120,
                'is_active' => 1,
                'image' => $file,
            ])
            ->assertRedirect(route('inventory-items.index'));

        $item = InventoryItem::where('sku', 'WAX-001')->firstOrFail();
        $this->assertNotNull($item->image_path);
        Storage::disk('public')->assertExists($item->image_path);

        // Verify image renders on inventory index & history
        $this->actingAs($this->owner)
            ->get(route('inventory-items.index'))
            ->assertOk()
            ->assertSee($item->image_url);

        $this->actingAs($this->owner)
            ->get(route('inventory-items.history', $item))
            ->assertOk()
            ->assertSee($item->image_url);

        // Replace image
        $oldPath = $item->image_path;
        $newFile = UploadedFile::fake()->image('wax-new.jpg', 300, 300);

        $this->actingAs($this->owner)
            ->put(route('inventory-items.update', $item), [
                'sku' => 'WAX-001',
                'name' => 'Carnauba Wax',
                'unit' => 'ml',
                'min_stock' => 100,
                'unit_cost' => 120,
                'is_active' => 1,
                'image' => $newFile,
            ])
            ->assertRedirect(route('inventory-items.index'));

        $item->refresh();
        $this->assertNotEquals($oldPath, $item->image_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($item->image_path);

        // Remove image
        $replacedPath = $item->image_path;
        $this->actingAs($this->owner)
            ->put(route('inventory-items.update', $item), [
                'sku' => 'WAX-001',
                'name' => 'Carnauba Wax',
                'unit' => 'ml',
                'min_stock' => 100,
                'unit_cost' => 120,
                'is_active' => 1,
                'remove_image' => 1,
            ])
            ->assertRedirect(route('inventory-items.index'));

        $item->refresh();
        $this->assertNull($item->image_path);
        $this->assertNull($item->image_url);
        Storage::disk('public')->assertMissing($replacedPath);
    }

    public function test_invalid_image_file_is_rejected_for_services_and_products(): void
    {
        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->actingAs($this->owner)
            ->post(route('services.store'), [
                'name' => 'Invalid Service',
                'code' => 'INV-01',
                'price' => 50000,
                'estimated_minutes' => 30,
                'image' => $invalidFile,
            ])
            ->assertSessionHasErrors('image');

        $this->actingAs($this->owner)
            ->post(route('inventory-items.store'), [
                'sku' => 'INV-SKU',
                'name' => 'Invalid Product',
                'unit' => 'pcs',
                'current_stock' => 10,
                'min_stock' => 2,
                'unit_cost' => 5000,
                'image' => $invalidFile,
            ])
            ->assertSessionHasErrors('image');
    }
}
