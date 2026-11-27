<?php

namespace Tests\Feature;

use App\Models\ExpenseCategory;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\RolePermissionService;
use App\Services\TransactionService;
use Carbon\Carbon;
use Database\Seeders\ExpenseCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class Phase2DataTimezoneProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_expense_category_seeder_is_idempotent(): void
    {
        $this->seed(ExpenseCategorySeeder::class);
        $countFirst = ExpenseCategory::count();
        $this->assertSame(9, $countFirst);

        $this->seed(ExpenseCategorySeeder::class);
        $countSecond = ExpenseCategory::count();
        $this->assertSame($countFirst, $countSecond);
    }

    public function test_expenses_page_shows_empty_state_cta_when_no_categories_exist(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $this->actingAs($owner)
            ->get(route('expenses.index'))
            ->assertOk()
            ->assertSee('Tambah Kategori')
            ->assertSee(route('expense-categories.index'));
    }

    public function test_service_without_recipe_shows_badge_logs_warning_and_command_lists_it(): void
    {
        $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $owner->assignRole('owner');

        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['name' => 'Cuci Tanpa Resep', 'price' => 50000]);

        $this->actingAs($owner)
            ->get(route('services.index'))
            ->assertOk()
            ->assertSee('Belum ada resep');

        $this->artisan('services:report-missing-recipes')
            ->expectsOutputToContain('Cuci Tanpa Resep')
            ->assertExitCode(0);

        Log::spy();

        app(TransactionService::class)->create([
            'plate_number' => 'B 5555 RCP',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ], $owner);

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message): bool => str_contains($message, 'no inventory recipe'));
    }

    public function test_transaction_show_and_receipt_convert_utc_timestamp_to_asia_jakarta(): void
    {
        $previousPhpTz = date_default_timezone_get();
        date_default_timezone_set('UTC');
        config([
            'app.timezone' => 'UTC',
            'app.display_timezone' => 'Asia/Jakarta',
        ]);

        try {
            $owner = User::factory()->create(['locale' => 'id', 'is_active' => true]);
            $owner->assignRole('owner');

            $utcTimestamp = Carbon::create(2026, 11, 26, 10, 47, 58, 'UTC');

            $tx = Transaction::create([
                'invoice_number' => 'INV-20261126-0099',
                'plate_number' => 'B 1047 UTC',
                'cashier_id' => $owner->id,
                'wash_status' => 'waiting',
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'subtotal' => 50000,
                'total_amount' => 50000,
                'transaction_at' => $utcTimestamp,
                'paid_at' => $utcTimestamp,
            ]);

            $this->actingAs($owner)
                ->get(route('transactions.show', $tx))
                ->assertOk()
                ->assertSee('2026-11-26 17:47:58 (Asia/Jakarta)');

            $this->actingAs($owner)
                ->get(route('transactions.receipt', $tx))
                ->assertOk()
                ->assertSee('2026-11-26 17:47 WIB');
        } finally {
            date_default_timezone_set($previousPhpTz);
        }
    }

    public function test_profile_and_password_update_rules_and_non_owner_isolation(): void
    {
        $otherUser = User::factory()->create([
            'email' => 'other@carwash.local',
            'password' => Hash::make('oldpassword1'),
            'is_active' => true,
        ]);
        $otherUser->assignRole('owner');

        $cashier = User::factory()->create([
            'name' => 'Kasir Satu',
            'email' => 'kasir1@carwash.local',
            'password' => Hash::make('secret1234'),
            'locale' => 'id',
            'is_active' => true,
        ]);
        $cashier->assignRole('cashier');

        // Cashier can access own profile, cannot access other users' edit page
        $this->actingAs($cashier)->get(route('profile.edit'))->assertOk();
        $this->actingAs($cashier)->get(route('users.edit', $otherUser))->assertForbidden();

        // Duplicate email rejected
        $this->actingAs($cashier)
            ->patch(route('profile.update'), [
                'name' => 'Kasir Satu',
                'email' => 'other@carwash.local',
                'locale' => 'id',
                'current_password' => 'secret1234',
            ])
            ->assertSessionHasErrors(['email']);

        // Wrong current_password rejected when changing password
        $this->actingAs($cashier)
            ->put(route('profile.password.update'), [
                'current_password' => 'wrongpass',
                'password' => 'newpass1234',
                'password_confirmation' => 'newpass1234',
            ])
            ->assertSessionHasErrors(['current_password']);

        // Same password as current rejected
        $this->actingAs($cashier)
            ->put(route('profile.password.update'), [
                'current_password' => 'secret1234',
                'password' => 'secret1234',
                'password_confirmation' => 'secret1234',
            ])
            ->assertSessionHasErrors(['password']);

        // Valid password change succeeds and logs without storing raw password
        $this->actingAs($cashier)
            ->put(route('profile.password.update'), [
                'current_password' => 'secret1234',
                'password' => 'newpass5678',
                'password_confirmation' => 'newpass5678',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('newpass5678', $cashier->fresh()->password));

        $log = Activity::query()
            ->where('subject_type', User::class)
            ->where('subject_id', $cashier->id)
            ->where('description', 'password_changed')
            ->first();

        $this->assertNotNull($log);
        $this->assertStringNotContainsString('newpass5678', json_encode($log->properties));
    }

    public function test_profile_password_endpoint_is_rate_limited_to_5_per_minute(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('secret1234'),
            'is_active' => true,
        ]);
        $user->assignRole('cashier');

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($user)
                ->put(route('profile.password.update'), [
                    'current_password' => 'wrongpass',
                    'password' => 'newpass1234',
                    'password_confirmation' => 'newpass1234',
                ])
                ->assertStatus(302);
        }

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'wrongpass',
                'password' => 'newpass1234',
                'password_confirmation' => 'newpass1234',
            ])
            ->assertStatus(429);
    }
}
