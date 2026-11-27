<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportService;
use App\Services\RolePermissionService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class Phase4ReportsAndStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_monthly_income_report_works_on_sqlite(): void
    {
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('pdo_sqlite tidak tersedia');
        }

        $previousDefault = config('database.default');
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        try {
            Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
            app(RolePermissionService::class)->ensureRolesExist();

            $owner = User::factory()->create(['is_active' => true]);
            $owner->assignRole('owner');

            Transaction::create([
                'invoice_number' => 'INV-SQL-01',
                'plate_number' => 'B 1111 SQL',
                'cashier_id' => $owner->id,
                'wash_status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'subtotal' => 50000,
                'total_amount' => 50000,
                'transaction_at' => Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'),
                'paid_at' => Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'),
            ]);

            $dataset = app(ReportService::class)->getReportDataset(
                'monthly_income',
                Carbon::create(2026, 10, 1, 0, 0, 0, 'Asia/Jakarta'),
                Carbon::create(2026, 10, 31, 23, 59, 59, 'Asia/Jakarta')
            );

            $this->assertCount(1, $dataset['rows']);
            $this->assertSame('2026-10', $dataset['rows'][0][0]);
            $this->assertSame(1, $dataset['rows'][0][1]);
        } finally {
            DB::purge('sqlite');
            config(['database.default' => $previousDefault]);
            DB::setDefaultConnection($previousDefault);
        }
    }

    public function test_monthly_income_report_respects_different_date_ranges_and_has_no_date_format(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        Transaction::create([
            'invoice_number' => 'INV-MO-00',
            'plate_number' => 'B 0000 SEP',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 40000,
            'total_amount' => 40000,
            'transaction_at' => Carbon::create(2026, 9, 15, 10, 0, 0, 'Asia/Jakarta'),
            'paid_at' => Carbon::create(2026, 9, 15, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        Transaction::create([
            'invoice_number' => 'INV-MO-01',
            'plate_number' => 'B 1111 OCT',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'transaction_at' => Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'),
            'paid_at' => Carbon::create(2026, 10, 15, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        Transaction::create([
            'invoice_number' => 'INV-MO-02',
            'plate_number' => 'B 2222 NOV',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'subtotal' => 75000,
            'total_amount' => 75000,
            'transaction_at' => Carbon::create(2026, 11, 10, 10, 0, 0, 'Asia/Jakarta'),
            'paid_at' => Carbon::create(2026, 11, 10, 10, 0, 0, 'Asia/Jakarta'),
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $reportService = app(ReportService::class);
        $octNov = $reportService->getReportDataset(
            'monthly_income',
            Carbon::create(2026, 10, 1, 0, 0, 0, 'Asia/Jakarta'),
            Carbon::create(2026, 11, 30, 23, 59, 59, 'Asia/Jakarta')
        );
        $sepOct = $reportService->getReportDataset(
            'monthly_income',
            Carbon::create(2026, 9, 1, 0, 0, 0, 'Asia/Jakarta'),
            Carbon::create(2026, 10, 31, 23, 59, 59, 'Asia/Jakarta')
        );

        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();

        $this->assertStringNotContainsStringIgnoringCase('DATE_FORMAT', $queries);

        $this->assertCount(2, $octNov['rows']);
        $this->assertSame('2026-10', $octNov['rows'][0][0]);
        $this->assertSame(1, $octNov['rows'][0][1]);
        $this->assertSame('2026-11', $octNov['rows'][1][0]);
        $this->assertSame(1, $octNov['rows'][1][1]);

        $this->assertCount(2, $sepOct['rows']);
        $this->assertSame('2026-09', $sepOct['rows'][0][0]);
        $this->assertSame(1, $sepOct['rows'][0][1]);
        $this->assertSame('2026-10', $sepOct['rows'][1][0]);
        $this->assertSame(1, $sepOct['rows'][1][1]);
    }

    public function test_wash_status_backward_transition_requires_manager_or_owner_with_reason(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $tx = Transaction::create([
            'invoice_number' => 'INV-ST-01',
            'plate_number' => 'B 1234 STS',
            'cashier_id' => $cashier->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 40000,
            'total_amount' => 40000,
            'transaction_at' => now('Asia/Jakarta'),
            'paid_at' => now('Asia/Jakarta'),
            'completed_at' => now('Asia/Jakarta'),
        ]);

        // Cashier cannot revert completed -> waiting
        $this->actingAs($cashier)->patch(route('transactions.status', $tx), [
            'wash_status' => 'waiting',
            'reason' => 'Kasir coba mundurkan status',
        ])->assertForbidden();

        // Manager without reason fails validation
        $this->actingAs($manager)->patch(route('transactions.status', $tx), [
            'wash_status' => 'washing',
            'reason' => 'abc',
        ])->assertSessionHasErrors('reason');

        // Manager with valid reason succeeds and logs activity
        $this->actingAs($manager)->patch(route('transactions.status', $tx), [
            'wash_status' => 'washing',
            'reason' => 'Pelanggan minta cuci ulang bagian kap',
        ])->assertRedirect();

        $this->assertSame('washing', $tx->fresh()->wash_status);

        $revertLog = Activity::where('subject_type', Transaction::class)
            ->where('subject_id', $tx->id)
            ->where('description', 'wash_status_reverted')
            ->firstOrFail();

        $this->assertSame('completed', $revertLog->properties['from_status']);
        $this->assertSame('washing', $revertLog->properties['to_status']);
        $this->assertSame($manager->id, $revertLog->causer_id);
        $this->assertNotNull($revertLog->created_at);
        $this->assertSame('Pelanggan minta cuci ulang bagian kap', $revertLog->properties['reason']);
    }

    public function test_mark_paid_only_once_and_payment_method_change_audited_for_manager_or_owner(): void
    {
        $cashier = User::factory()->create(['is_active' => true]);
        $cashier->assignRole('cashier');

        $manager = User::factory()->create(['is_active' => true]);
        $manager->assignRole('manager');

        $tx = Transaction::create([
            'invoice_number' => 'INV-PAY-01',
            'plate_number' => 'B 5678 PAY',
            'cashier_id' => $cashier->id,
            'wash_status' => 'ready',
            'payment_status' => 'unpaid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'total_amount' => 50000,
            'transaction_at' => now('Asia/Jakarta'),
        ]);

        // First markPaid succeeds
        $this->actingAs($cashier)->patch(route('transactions.pay', $tx), [
            'payment_method' => 'cash',
        ])->assertRedirect();

        $this->assertSame('paid', $tx->fresh()->payment_status);

        // Second markPaid with same method is rejected
        $this->actingAs($cashier)->patch(route('transactions.pay', $tx), [
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('payment_status');

        // Cashier cannot change payment_method after paid
        $this->actingAs($cashier)->patch(route('transactions.pay', $tx), [
            'payment_method' => 'qris',
            'reason' => 'Coba ubah oleh kasir',
        ])->assertForbidden();

        // Manager cannot change payment_method without reason
        $this->actingAs($manager)->patch(route('transactions.pay', $tx), [
            'payment_method' => 'qris',
        ])->assertSessionHasErrors('reason');

        // Manager can change payment_method with reason and audit log is created
        $this->actingAs($manager)->patch(route('transactions.pay', $tx), [
            'payment_method' => 'qris',
            'reason' => 'Pelanggan batal tunai, bayar via QRIS',
        ])->assertRedirect();

        $this->assertSame('qris', $tx->fresh()->payment_method);

        $log = Activity::where('subject_type', Transaction::class)
            ->where('subject_id', $tx->id)
            ->where('description', 'payment_method_changed')
            ->firstOrFail();

        $this->assertSame('cash', $log->properties['old_payment_method']);
        $this->assertSame('qris', $log->properties['new_payment_method']);
        $this->assertSame($manager->id, $log->causer_id);
        $this->assertSame($manager->id, $log->properties['changed_by']);
        $this->assertNotEmpty($log->properties['changed_at']);
        $this->assertNotNull($log->created_at);
        $this->assertSame('Pelanggan batal tunai, bayar via QRIS', $log->properties['reason']);
    }
}
