<?php

namespace Tests\Feature;

use App\Exports\CarWashReportExport;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Service;
use App\Models\ServicePriceRequest;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\RolePermissionService;
use App\Services\Sheets\SheetsFormatter;
use App\Services\TwoFactorService;
use App\Services\UserService;
use App\Support\Currency;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class SecurityAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_dashboard_hides_financial_and_inventory_data_from_unauthorized_roles(): void
    {
        $cashier = User::factory()->create(['locale' => 'id', 'is_active' => true]);
        $cashier->assignRole('cashier');

        $response = $this->actingAs($cashier)->get(route('dashboard'));
        $response->assertOk();
        $response->assertDontSee('Pendapatan Hari Ini');
        $response->assertDontSee('carwash30DayChart');
        $response->assertDontSee('Stok Menipis');
    }

    public function test_manager_cannot_bypass_price_approval_via_vehicle_type_controller(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $vt = VehicleType::factory()->create(['name' => 'Sedan', 'code' => 'SEDAN']);
        $vt->syncBasePrice(50000);

        $this->actingAs($manager)->put(route('vehicle-types.update', $vt), [
            'name' => 'Sedan',
            'code' => 'SEDAN',
            'price' => 0,
            'is_active' => true,
        ])->assertRedirect();

        $this->assertSame(50000, $vt->fresh()->price);
        $this->assertDatabaseHas('service_price_requests', [
            'service_id' => $vt->basePriceService->id,
            'proposed_price' => 0,
            'status' => 'pending',
            'requested_by' => $manager->id,
        ]);
    }

    public function test_two_factor_disable_requires_password_and_totp_and_secret_is_encrypted(): void
    {
        $owner = User::factory()->create([
            'password' => Hash::make('owner-secret'),
            'is_active' => true,
        ]);
        $owner->assignRole('owner');

        $totp = app(TwoFactorService::class);
        $secret = $totp->generateSecret();

        $this->actingAs($owner)
            ->withSession(['two_factor_pending_secret' => $secret])
            ->post(route('two-factor.enable'), [
                'current_password' => 'owner-secret',
                'code' => $totp->getCode($secret),
            ])
            ->assertRedirect();

        $rawDbSecret = DB::table('users')->where('id', $owner->id)->value('two_factor_secret');
        $this->assertNotSame($secret, $rawDbSecret);
        $this->assertSame($secret, $owner->fresh()->two_factor_secret);

        // Disable without password/code must fail
        $this->actingAs($owner)
            ->post(route('two-factor.disable'), [])
            ->assertSessionHasErrors(['current_password', 'code']);

        $this->assertTrue($owner->fresh()->hasTwoFactorEnabled());

        // Disable with valid password and TOTP succeeds
        $this->actingAs($owner)
            ->post(route('two-factor.disable'), [
                'current_password' => 'owner-secret',
                'code' => $totp->getCode($secret),
            ])
            ->assertRedirect();

        $this->assertFalse($owner->fresh()->hasTwoFactorEnabled());
    }

    public function test_two_factor_challenge_is_rate_limited_and_blocks_replay(): void
    {
        $owner = User::factory()->create([
            'password' => Hash::make('owner-secret'),
            'is_active' => true,
        ]);
        $owner->assignRole('owner');

        $totp = app(TwoFactorService::class);
        $secret = $totp->generateSecret();
        $owner->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();

        // 5 failed attempts trigger lockout on 6th
        for ($i = 0; $i < 5; $i++) {
            $this->withSession([
                'two_factor:user_id' => $owner->id,
                'two_factor:expires_at' => now()->addMinutes(5)->timestamp,
            ])->post(route('two-factor.verify'), ['code' => '000000'])
                ->assertSessionHasErrors('code');
        }

        $this->withSession([
            'two_factor:user_id' => $owner->id,
            'two_factor:expires_at' => now()->addMinutes(5)->timestamp,
        ])->post(route('two-factor.verify'), ['code' => $totp->getCode($secret)])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_password_hash_is_excluded_from_activity_logs(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('super-secret-password'),
            'is_active' => true,
        ]);

        $activities = Activity::where('subject_type', User::class)
            ->where('subject_id', $user->id)
            ->get();

        foreach ($activities as $activity) {
            $attributes = $activity->properties->get('attributes', []);
            $this->assertArrayNotHasKey('password', $attributes);
            $this->assertArrayNotHasKey('two_factor_secret', $attributes);
        }
    }

    public function test_owner_cannot_demote_or_deactivate_self(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $this->expectException(AuthorizationException::class);

        app(UserService::class)->update($owner, [
            'name' => $owner->name,
            'email' => $owner->email,
            'role' => 'cashier',
            'is_active' => true,
        ], $owner);
    }

    public function test_sync_retry_rejects_non_uuid_and_non_sheets_jobs(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        // 'all' is blocked by UUID route constraint (404)
        $this->actingAs($owner)
            ->post('/sync-status/retry/all')
            ->assertNotFound();

        // Non-sheets failed job UUID is forbidden (403)
        $uuid = (string) Str::uuid();
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid,
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\SomeOtherJob']),
            'exception' => 'Error',
            'failed_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post(route('sync-status.retry', ['uuid' => $uuid]))
            ->assertForbidden();
    }

    public function test_excel_and_sheets_exports_neutralize_formula_injection(): void
    {
        $export = new CarWashReportExport(
            'Test',
            ['Name', 'Amount', 'Fallback'],
            [['=HYPERLINK("http://evil.test")', 50000, '-'], ['+1+1', -100, '@SUM(A1)']]
        );

        $rows = $export->array();
        $this->assertSame("'=HYPERLINK(\"http://evil.test\")", $rows[0][0]);
        $this->assertSame(50000, $rows[0][1]);
        $this->assertSame('-', $rows[0][2]);
        $this->assertSame("'+1+1", $rows[1][0]);
        $this->assertSame(-100, $rows[1][1]);
        $this->assertSame("'@SUM(A1)", $rows[1][2]);

        $expense = new Expense([
            'id' => 1,
            'description' => '=IMPORTXML("http://evil.test","/")',
            'amount' => 10000,
            'payment_method' => 'cash',
            'category' => 'other',
            'notes' => '-1+2',
        ]);
        $formatted = app(SheetsFormatter::class)->formatExpense($expense);
        $this->assertSame("'=IMPORTXML(\"http://evil.test\",\"/\")", $formatted[3]);
        $this->assertSame("'-1+2", $formatted[7]);
    }

    public function test_expense_pdf_receipt_is_served_as_sandboxed_attachment(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('receipts/test.pdf', '%PDF-1.4 fake');

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');
        $category = ExpenseCategory::factory()->create();

        $expense = Expense::create([
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $category->id,
            'category' => 'other',
            'description' => 'Test PDF',
            'amount' => 10000,
            'payment_method' => 'cash',
            'receipt_path' => 'receipts/test.pdf',
            'user_id' => $owner->id,
        ]);

        $response = $this->actingAs($owner)->get(route('expenses.receipt', $expense));
        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_report_rejects_invalid_date_and_cashier_cannot_extreme_backdate(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $this->actingAs($owner)
            ->get(route('reports.index', ['start_date' => 'not-a-date']))
            ->assertSessionHasErrors('start_date');

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');
        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 30000]);

        $this->actingAs($cashier)->post(route('transactions.store'), [
            'transaction_at' => '2020-01-01',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('transaction_at');

        $this->assertNull(Currency::parseIdr('abc123'));
        $this->assertSame(-50000, Currency::parseIdr('Rp -50.000'));
    }
}
