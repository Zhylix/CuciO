<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\InventoryService;
use App\Services\ReportService;
use App\Services\RolePermissionService;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class FinancialIntegrityPhase1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_cashier_cannot_complete_unpaid_transaction_even_with_override_flag(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $tx = Transaction::create([
            'invoice_number' => 'INV-20261126-0001',
            'plate_number' => 'B 1111 AAA',
            'cashier_id' => $cashier->id,
            'wash_status' => 'ready',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'transaction_at' => now(),
        ]);

        // Without flag -> JSON returns 422 with code payment_required
        $this->actingAs($cashier)
            ->patchJson(route('transactions.status', $tx), [
                'wash_status' => 'completed',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'payment_required');

        // With override flag -> cashier is forbidden
        $this->actingAs($cashier)
            ->patchJson(route('transactions.status', $tx), [
                'wash_status' => 'completed',
                'allow_unpaid_completion' => true,
                'reason' => 'Customer left early',
            ])
            ->assertForbidden();

        $this->assertSame('ready', $tx->fresh()->wash_status);
    }

    public function test_owner_can_complete_unpaid_transaction_with_flag_and_reason_and_it_is_logged(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $tx = Transaction::create([
            'invoice_number' => 'INV-20261126-0002',
            'plate_number' => 'B 2222 BBB',
            'cashier_id' => $owner->id,
            'wash_status' => 'ready',
            'payment_status' => 'unpaid',
            'payment_method' => 'qris',
            'subtotal' => 100000,
            'total_amount' => 100000,
            'transaction_at' => now(),
        ]);

        // Missing reason -> validation error
        $this->actingAs($owner)
            ->patchJson(route('transactions.status', $tx), [
                'wash_status' => 'completed',
                'allow_unpaid_completion' => true,
                'reason' => '   ',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reason']);

        // Valid reason -> succeeds and logs to Spatie activity_log
        $this->actingAs($owner)
            ->patch(route('transactions.status', $tx), [
                'wash_status' => 'completed',
                'allow_unpaid_completion' => 1,
                'reason' => 'Corporate fleet monthly billing',
            ])
            ->assertRedirect();

        $tx->refresh();
        $this->assertSame('completed', $tx->wash_status);
        $this->assertSame('unpaid', $tx->payment_status);
        $this->assertNotNull($tx->completed_at);

        $log = Activity::query()
            ->where('subject_type', Transaction::class)
            ->where('subject_id', $tx->id)
            ->where('description', 'completed_unpaid_override')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame($owner->id, $log->causer_id);
        $this->assertSame('Corporate fleet monthly billing', $log->properties->get('reason'));
    }

    public function test_completed_and_paid_transaction_succeeds_normally(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $tx = Transaction::create([
            'invoice_number' => 'INV-20261126-0003',
            'plate_number' => 'B 3333 CCC',
            'cashier_id' => $cashier->id,
            'wash_status' => 'ready',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 75000,
            'total_amount' => 75000,
            'transaction_at' => now(),
            'paid_at' => now(),
        ]);

        $this->actingAs($cashier)
            ->patch(route('transactions.status', $tx), [
                'wash_status' => 'completed',
            ])
            ->assertRedirect();

        $this->assertSame('completed', $tx->fresh()->wash_status);
    }

    public function test_report_summary_excludes_unpaid_from_revenue_and_tracks_receivables_separately(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        Transaction::create([
            'invoice_number' => 'INV-20261126-0010',
            'plate_number' => 'B 4444 DDD',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 80000,
            'total_amount' => 80000,
            'transaction_at' => now(),
            'paid_at' => now(),
        ]);

        Transaction::create([
            'invoice_number' => 'INV-20261126-0011',
            'plate_number' => 'B 5555 EEE',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'unpaid',
            'payment_method' => 'qris',
            'subtotal' => 100000,
            'total_amount' => 100000,
            'transaction_at' => now(),
            'completed_at' => now(),
        ]);

        $summary = app(ReportService::class)->getSummary(now()->startOfDay(), now()->endOfDay());

        $this->assertSame(80000, $summary['net_revenue']);
        $this->assertSame(1, $summary['unpaid_completed_count']);
        $this->assertSame(100000, $summary['unpaid_completed_amount']);

        $this->artisan('transactions:report-unpaid-completed')
            ->expectsOutputToContain('INV-20261126-0011')
            ->assertExitCode(0);
    }

    public function test_sequential_20_transactions_generate_unique_sequential_invoice_numbers(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 14, 0, 0, 'Asia/Jakarta'));

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');
        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 50000]);

        $serviceInstance = app(TransactionService::class);
        $invoices = [];

        for ($i = 1; $i <= 20; $i++) {
            $tx = $serviceInstance->create([
                'plate_number' => sprintf('B %04d TST', $i),
                'vehicle_type_id' => $vt->id,
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'items' => [
                    ['service_id' => $service->id, 'quantity' => 1],
                ],
            ], $cashier);

            $invoices[] = $tx->invoice_number;
        }

        $this->assertCount(20, array_unique($invoices));
        $this->assertSame('INV-20261126-0001', $invoices[0]);
        $this->assertSame('INV-20261126-0020', $invoices[19]);
    }

    public function test_invoice_generation_retries_on_unique_constraint_collision(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 15, 0, 0, 'Asia/Jakarta'));

        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');
        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 50000]);

        Transaction::create([
            'invoice_number' => 'INV-20261126-0001',
            'plate_number' => 'B 9999 COL',
            'cashier_id' => $cashier->id,
            'wash_status' => 'waiting',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'transaction_at' => now(),
        ]);

        // Force first call to return existing invoice number, second call to return next unique number
        $mockService = new class(app(InventoryService::class)) extends TransactionService {
            private int $calls = 0;

            protected function generateInvoiceNumber(): string
            {
                $this->calls++;
                if ($this->calls === 1) {
                    return 'INV-20261126-0001';
                }

                return parent::generateInvoiceNumber();
            }
        };

        $tx = $mockService->create([
            'plate_number' => 'B 8888 RET',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [
                ['service_id' => $service->id, 'quantity' => 1],
            ],
        ], $cashier);

        $this->assertSame('INV-20261126-0002', $tx->invoice_number);
    }

    public function test_invoice_sequence_resets_daily_using_asia_jakarta_midnight(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');
        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 50000]);
        $serviceInstance = app(TransactionService::class);

        // 23:55 WIB on Nov 26 (= 16:55 UTC)
        Carbon::setTestNow(Carbon::create(2026, 11, 26, 23, 55, 0, 'Asia/Jakarta'));
        $txDay1 = $serviceInstance->create([
            'plate_number' => 'B 1001 WIB',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ], $cashier);

        // 00:05 WIB on Nov 27 (= 17:05 UTC on Nov 26!)
        Carbon::setTestNow(Carbon::create(2026, 11, 27, 0, 5, 0, 'Asia/Jakarta'));
        $txDay2 = $serviceInstance->create([
            'plate_number' => 'B 1002 WIB',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ], $cashier);

        $this->assertSame('INV-20261126-0001', $txDay1->invoice_number);
        $this->assertSame('INV-20261127-0001', $txDay2->invoice_number);
    }
}
