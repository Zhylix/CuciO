<?php

namespace Tests\Feature;

use App\Models\BusinessSetting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteLogoTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        app(RolePermissionService::class)->ensureRolesExist();

        $this->owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $this->owner->assignRole('owner');

        $this->manager = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $this->manager->assignRole('manager');
    }

    public function test_owner_can_upload_replace_and_remove_website_logo(): void
    {
        $file = UploadedFile::fake()->image('logo.png', 200, 200);

        $this->actingAs($this->owner)
            ->put(route('business-settings.update'), [
                'business_name' => 'CuciO Pro',
                'logo' => $file,
            ])
            ->assertRedirect(route('business-settings.edit'));

        $setting = BusinessSetting::current();
        $this->assertNotNull($setting->logo_path);
        Storage::disk('public')->assertExists($setting->logo_path);

        // Renders in sidebar (dashboard), login page, and receipt
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee($setting->logo_url);

        $tx = Transaction::create([
            'invoice_number' => 'INV-LOGO-001',
            'plate_number' => 'B 1234 LOG',
            'cashier_id' => $this->owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'transaction_at' => now(),
            'paid_at' => now(),
        ]);

        $this->actingAs($this->owner)
            ->get(route('transactions.receipt', $tx))
            ->assertOk()
            ->assertSee($setting->logo_url);

        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee($setting->logo_url);

        // Replace logo
        $oldPath = $setting->logo_path;
        $newFile = UploadedFile::fake()->image('logo-new.webp', 200, 200);

        $this->actingAs($this->owner)
            ->put(route('business-settings.update'), [
                'business_name' => 'CuciO Pro',
                'logo' => $newFile,
            ])
            ->assertRedirect(route('business-settings.edit'));

        $setting->refresh();
        $this->assertNotEquals($oldPath, $setting->logo_path);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($setting->logo_path);

        // Remove via remove_image flag
        $replacedPath = $setting->logo_path;

        $this->actingAs($this->owner)
            ->put(route('business-settings.update'), [
                'business_name' => 'CuciO Pro',
                'remove_image' => 1,
            ])
            ->assertRedirect(route('business-settings.edit'));

        $setting->refresh();
        $this->assertNull($setting->logo_path);
        $this->assertNull($setting->logo_url);
        Storage::disk('public')->assertMissing($replacedPath);
    }

    public function test_owner_can_delete_logo_via_destroy_route(): void
    {
        $file = UploadedFile::fake()->image('logo.jpg', 200, 200);

        $this->actingAs($this->owner)
            ->put(route('business-settings.update'), [
                'logo' => $file,
            ])
            ->assertRedirect(route('business-settings.edit'));

        $setting = BusinessSetting::current();
        $path = $setting->logo_path;
        Storage::disk('public')->assertExists($path);

        $this->actingAs($this->owner)
            ->delete(route('business-settings.logo.destroy'))
            ->assertRedirect(route('business-settings.edit'));

        $setting->refresh();
        $this->assertNull($setting->logo_path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_non_owner_cannot_manage_website_logo_and_invalid_files_are_rejected(): void
    {
        $file = UploadedFile::fake()->image('logo.png', 200, 200);

        $this->actingAs($this->manager)
            ->put(route('business-settings.update'), ['logo' => $file])
            ->assertForbidden();

        $this->actingAs($this->manager)
            ->delete(route('business-settings.logo.destroy'))
            ->assertForbidden();

        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');

        $this->actingAs($this->owner)
            ->put(route('business-settings.update'), ['logo' => $invalidFile])
            ->assertSessionHasErrors('logo');
    }
}
