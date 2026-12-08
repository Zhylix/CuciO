<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\Service;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\RolePermissionService;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndFinalizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('correct-password'),
            'is_active' => true,
        ]);
        $user->assignRole('cashier');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        // 6th attempt should be throttled
        $response = $this->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_owner_can_enable_and_verify_two_factor_authentication(): void
    {
        $owner = User::factory()->create([
            'password' => Hash::make('owner-secret'),
            'is_active' => true,
        ]);
        $owner->assignRole('owner');

        $totp = app(TwoFactorService::class);
        $secret = $totp->generateSecret();
        $validCode = $totp->getCode($secret);

        $this->actingAs($owner)
            ->withSession(['two_factor_pending_secret' => $secret])
            ->post(route('two-factor.enable'), [
                'current_password' => 'owner-secret',
                'code' => $validCode,
            ])
            ->assertRedirect();

        $this->assertTrue($owner->fresh()->hasTwoFactorEnabled());

        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login.attempt'), [
            'email' => $owner->email,
            'password' => 'owner-secret',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();

        $this->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');

        $this->post(route('two-factor.verify'), ['code' => $totp->getCode($secret)])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($owner);
    }

    public function test_two_factor_settings_renders_qr_code_and_localized_labels(): void
    {
        $owner = User::factory()->create([
            'locale' => 'id',
            'is_active' => true,
        ]);
        $owner->assignRole('owner');

        $response = $this->actingAs($owner)->get(route('two-factor.settings'));

        $response->assertOk();
        $response->assertSee('<svg', false);
        $response->assertSee('Autentikasi Dua Faktor (Owner)');
        $response->assertSee('Aktifkan 2FA');
    }

    public function test_activity_log_viewer_is_restricted_to_owner(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $this->actingAs($manager)->get(route('activity-logs.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('activity-logs.index'))->assertOk();
    }

    public function test_end_to_end_main_business_flow(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $vt = VehicleType::factory()->create();
        $item = InventoryItem::factory()->create(['current_stock' => 1000, 'min_stock' => 100, 'unit_cost' => 20]);
        $service = Service::factory()->create(['price' => 50000]);
        $service->recipes()->create(['inventory_item_id' => $item->id, 'quantity_used' => 50]);
        $category = ExpenseCategory::factory()->create();

        // 1. POS Transaction
        $this->actingAs($owner)->post(route('transactions.store'), [
            'plate_number' => 'B 9999 ETE',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        // 2. Stock deducted
        $this->assertEquals(950.0, (float) $item->fresh()->current_stock);

        // 3. Expense recorded
        $this->actingAs($owner)->post(route('expenses.store'), [
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $category->id,
            'description' => 'Water bill',
            'amount' => 10000,
            'payment_method' => 'cash',
        ])->assertRedirect(route('expenses.index'));

        // 4. Reports & Activity Log accessible
        $this->actingAs($owner)->get(route('reports.index', ['type' => 'profit_loss']))->assertOk();
        $this->actingAs($owner)->get(route('activity-logs.index'))->assertOk();
        $this->actingAs($owner)->get(route('sync-status.index'))->assertOk();
    }
}
