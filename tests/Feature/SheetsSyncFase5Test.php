<?php

namespace Tests\Feature;

use App\Jobs\Sheets\SyncModelToSheetJob;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Service;
use App\Models\SheetSyncLog;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\RolePermissionService;
use App\Services\Sheets\SheetsClientInterface;
use App\Services\Sheets\SheetsFormatter;
use App\Services\Sheets\SheetsSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SheetsSyncFase5Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RolePermissionService::class)->ensureRolesExist();
    }

    public function test_all_six_tabs_and_headers_are_in_english(): void
    {
        $formatter = app(SheetsFormatter::class);

        $this->assertSame('Income', config('sheets.tabs.income'));
        $this->assertSame('Income Detail', config('sheets.tabs.income_detail'));
        $this->assertSame('Expenses', config('sheets.tabs.expenses'));
        $this->assertSame('Inventory Purchases', config('sheets.tabs.inventory_purchases'));
        $this->assertSame('Inventory Usage', config('sheets.tabs.inventory_usage'));
        $this->assertSame('Stock Balance', config('sheets.tabs.stock_balance'));
        $this->assertSame('Monthly Summary', config('sheets.tabs.monthly_summary'));

        $this->assertSame('Waktu', $formatter->headersFor('income')[0]);
        $this->assertCount(4, $formatter->headersFor('income'));
        $this->assertSame('Invoice Number', $formatter->headersFor('income_detail')[0]);
        $this->assertCount(15, $formatter->headersFor('income_detail'));
        $this->assertSame('Expense Date', $formatter->headersFor('expenses')[1]);
        $this->assertSame('Purchase Date', $formatter->headersFor('inventory_purchases')[1]);
        $this->assertSame('Usage Date', $formatter->headersFor('inventory_usage')[1]);
        $this->assertSame('Current Stock', $formatter->headersFor('stock_balance')[3]);
        $this->assertSame('Net Profit (IDR)', $formatter->headersFor('monthly_summary')[7]);
    }

    public function test_sheets_commands_run_cleanly(): void
    {
        $this->artisan('sheets:check')->assertSuccessful();
        $this->artisan('sheets:setup')->assertSuccessful();
        $this->artisan('sheets:rebuild --sync')->assertSuccessful();

        $this->assertDatabaseHas('sheet_sync_logs', [
            'job_name' => 'sheets:rebuild --sync',
            'tab_name' => 'Income',
        ]);
    }

    public function test_model_create_and_delete_dispatch_sync_job_and_track_sheet_row_id(): void
    {
        config()->set('sheets.immediate', false);
        Queue::fake();

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $vt = VehicleType::factory()->create();
        $service = Service::factory()->create(['price' => 50000]);

        $this->actingAs($owner)->post(route('transactions.store'), [
            'plate_number' => 'B 5555 SHP',
            'vehicle_type_id' => $vt->id,
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'items' => [['service_id' => $service->id, 'quantity' => 1]],
        ])->assertRedirect(route('pos.index'));

        Queue::assertPushedOn('sheets', SyncModelToSheetJob::class);

        $tx = Transaction::firstOrFail();
        $this->assertNull($tx->sheet_row_id);

        // Execute syncModel directly (simulating worker)
        app(SheetsSyncService::class)->syncModel($tx, 'upsert');
        $this->assertNotNull($tx->fresh()->sheet_row_id);

        // Delete clears sheet_row_id
        app(SheetsSyncService::class)->syncModel($tx->fresh(), 'delete');
        $this->assertNull($tx->fresh()->sheet_row_id);
    }

    public function test_expense_observer_dispatches_sync_job(): void
    {
        config()->set('sheets.immediate', false);
        Queue::fake();

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $category = ExpenseCategory::factory()->create();

        Expense::create([
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $category->id,
            'category' => 'utilities',
            'description' => 'Water bill',
            'amount' => 100000,
            'payment_method' => 'cash',
            'user_id' => $owner->id,
        ]);

        Queue::assertPushedOn('sheets', SyncModelToSheetJob::class);
    }

    public function test_immediate_mode_syncs_expense_synchronously_without_queue(): void
    {
        config()->set('sheets.immediate', true);

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $category = ExpenseCategory::factory()->create();

        Expense::create([
            'expense_date' => now()->toDateString(),
            'expense_category_id' => $category->id,
            'category' => 'utilities',
            'description' => 'Electricity bill',
            'amount' => 150000,
            'payment_method' => 'cash',
            'user_id' => $owner->id,
        ]);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseHas('sheet_sync_logs', [
            'tab_name' => 'Expenses',
            'action' => 'upsert',
        ]);
    }

    public function test_sync_status_latest_endpoint_returns_latest_log_and_pending_count(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $log = SheetSyncLog::create([
            'job_name' => 'App\\Jobs\\Sheets\\SyncSheetsSummaryJob',
            'tab_name' => 'Monthly Summary',
            'action' => 'sync',
            'status' => 'success',
            'rows_affected' => 12,
            'retry_count' => 0,
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        $this->actingAs($owner)
            ->getJson(route('sync-status.latest'))
            ->assertOk()
            ->assertJson([
                'pending_jobs_count' => 0,
                'latest_log' => [
                    'id' => $log->id,
                    'tab_name' => 'Monthly Summary',
                    'status' => 'success',
                    'rows_affected' => 12,
                ],
            ]);
    }

    public function test_sync_now_flashes_error_toast_when_not_configured(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        config()->set('sheets.enabled', false);

        $this->actingAs($owner)
            ->post(route('sync-status.sync-now'))
            ->assertRedirect()
            ->assertSessionHas('error')
            ->assertSessionHasErrors('sheets');
    }

    public function test_expenses_and_expense_summary_tabs_include_per_category_subtotals(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $util = ExpenseCategory::factory()->create(['code' => 'UTILITIES', 'name' => 'Listrik & Air']);
        $ops = ExpenseCategory::factory()->create(['code' => 'OPS', 'name' => 'Operasional']);

        Expense::withoutEvents(function () use ($owner, $util, $ops): void {
            Expense::factory()->create([
                'expense_category_id' => $util->id,
                'category' => 'utilities',
                'amount' => 120000,
                'user_id' => $owner->id,
            ]);
            Expense::factory()->create([
                'expense_category_id' => $util->id,
                'category' => 'utilities',
                'amount' => 80000,
                'user_id' => $owner->id,
            ]);
            Expense::factory()->create([
                'expense_category_id' => $ops->id,
                'category' => 'ops',
                'amount' => 50000,
                'user_id' => $owner->id,
            ]);
        });

        $captured = [];
        $fakeClient = \Mockery::mock(SheetsClientInterface::class);
        $fakeClient->shouldReceive('isEnabled')->andReturn(true);
        $fakeClient->shouldReceive('replaceTab')->andReturnUsing(function (string $tabName, array $rows) use (&$captured): void {
            $captured[$tabName] = $rows;
        });

        $this->app->instance(SheetsClientInterface::class, $fakeClient);
        $service = app(SheetsSyncService::class);
        $service->syncExpenses();
        $service->syncExpenseSummary();

        // Expenses tab includes per-category summary columns J:M
        $expensesRows = $captured['Expenses'] ?? [];
        $this->assertSame('Subtotal (IDR)', $expensesRows[0][12] ?? null);
        $this->assertSame(['UTILITIES', 'Listrik & Air', 2, 200000], array_slice($expensesRows[1], 9, 4));
        $this->assertSame(['OPS', 'Operasional', 1, 50000], array_slice($expensesRows[2], 9, 4));
        $this->assertSame(['', 'TOTAL', 3, 250000], array_slice($expensesRows[3], 9, 4));

        // Expenses tab also includes per-category subtotal & total rows below the main table (A:H)
        $this->assertSame(['', '', 'SUBTOTAL PER CATEGORY', 'Category (Items)', 'Subtotal (IDR)', '', '', ''], array_slice($expensesRows[5], 0, 8));
        $this->assertSame(['', '', 'UTILITIES', 'Listrik & Air (2 item)', 200000, '', '', ''], array_slice($expensesRows[6], 0, 8));
        $this->assertSame(['', '', 'OPS', 'Operasional (1 item)', 50000, '', '', ''], array_slice($expensesRows[7], 0, 8));
        $this->assertSame(['', '', '', 'TOTAL (3 item)', 250000, '', '', ''], array_slice($expensesRows[8], 0, 8));

        // Dedicated Expense Summary tab
        $summaryRows = $captured['Expense Summary'] ?? [];
        $this->assertSame(['Category Code', 'Category Name', 'Item Count', 'Subtotal (IDR)'], $summaryRows[0] ?? null);
        $this->assertSame(['UTILITIES', 'Listrik & Air', 2, 200000], $summaryRows[1] ?? null);
        $this->assertSame(['OPS', 'Operasional', 1, 50000], $summaryRows[2] ?? null);
        $this->assertSame(['', 'TOTAL', 3, 250000], $summaryRows[3] ?? null);
    }

    public function test_deleting_soft_deleted_transaction_removes_it_from_google_sheets_and_updates_summary(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $service = Service::factory()->create(['price' => 50000]);

        $tx = Transaction::withoutEvents(function () use ($owner, $service): Transaction {
            $t = Transaction::create([
                'invoice_number' => 'INV-20261205-0099',
                'plate_number' => 'B 9999 DEL',
                'cashier_id' => $owner->id,
                'wash_status' => 'waiting',
                'payment_status' => 'unpaid',
                'payment_method' => 'cash',
                'subtotal' => $service->price,
                'discount_amount' => 0,
                'total_amount' => $service->price,
                'washer_commission' => 0,
                'transaction_at' => now(),
                'sheet_row_id' => 2,
            ]);
            $t->delete();

            return $t;
        });

        $deletedRows = [];
        $replacedTabs = [];

        $fakeClient = \Mockery::mock(SheetsClientInterface::class);
        $fakeClient->shouldReceive('isEnabled')->andReturn(true);
        $fakeClient->shouldReceive('deleteRow')->once()->andReturnUsing(function (string $tabName, int $rowNumber) use (&$deletedRows): void {
            $deletedRows[] = [$tabName, $rowNumber];
        });
        $fakeClient->shouldReceive('replaceTab')->andReturnUsing(function (string $tabName, array $rows) use (&$replacedTabs): void {
            $replacedTabs[$tabName] = $rows;
        });
        $fakeClient->shouldNotReceive('appendRow');
        $fakeClient->shouldNotReceive('updateRow');

        $this->app->instance(SheetsClientInterface::class, $fakeClient);

        // Upsert on a trashed model should be ignored
        (new SyncModelToSheetJob(Transaction::class, $tx->id, 'upsert'))
            ->handle(app(SheetsSyncService::class));

        // Delete job finds the soft-deleted transaction, deletes row, and refreshes Income + Monthly Summary
        (new SyncModelToSheetJob(Transaction::class, $tx->id, 'delete'))
            ->handle(app(SheetsSyncService::class));

        $this->assertSame([['Income', 2]], $deletedRows);
        $this->assertNull($tx->fresh()->sheet_row_id);
        $this->assertArrayHasKey('Income', $replacedTabs);
        $this->assertCount(1, $replacedTabs['Income']); // Header only; deleted transaction excluded
        $this->assertArrayHasKey('Income Detail', $replacedTabs);
        $this->assertCount(1, $replacedTabs['Income Detail']);
        $this->assertArrayHasKey('Monthly Summary', $replacedTabs);
    }

    public function test_income_and_income_detail_group_with_daily_weekly_monthly_and_grand_subtotals(): void
    {
        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $createTx = function (string $invoice, int $amount, string $dateTime) use ($owner): Transaction {
            return Transaction::withoutEvents(fn () => Transaction::create([
                'invoice_number' => $invoice,
                'plate_number' => 'B 1234 TST',
                'cashier_id' => $owner->id,
                'wash_status' => 'completed',
                'payment_status' => 'paid',
                'payment_method' => 'cash',
                'subtotal' => $amount,
                'discount_amount' => 0,
                'total_amount' => $amount,
                'washer_commission' => 0,
                'transaction_at' => \Carbon\Carbon::parse($dateTime, 'Asia/Jakarta'),
            ]));
        };

        $tx1 = $createTx('INV-20261214-0001', 20000, '2026-12-14 10:00:00'); // Week 2026-12-14..20
        $tx2 = $createTx('INV-20261214-0002', 30000, '2026-12-14 14:00:00'); // Same day
        $tx3 = $createTx('INV-20261215-0001', 50000, '2026-12-15 09:00:00'); // Next day, same week
        $tx4 = $createTx('INV-20261221-0001', 40000, '2026-12-21 11:00:00'); // Next week, same month

        $captured = [];
        $fakeClient = \Mockery::mock(SheetsClientInterface::class);
        $fakeClient->shouldReceive('isEnabled')->andReturn(true);
        $fakeClient->shouldReceive('replaceTab')->andReturnUsing(function (string $tabName, array $rows) use (&$captured): void {
            $captured[$tabName] = $rows;
        });

        $this->app->instance(SheetsClientInterface::class, $fakeClient);
        $service = app(SheetsSyncService::class);
        $service->syncIncome();
        $service->syncIncomeDetail();

        $income = $captured['Income'] ?? [];
        // Row 0: header, Row 1-2: Dec 14 tx, Row 3: Daily Dec 14, Row 4: Dec 15 tx, Row 5: Daily Dec 15,
        // Row 6: Weekly Dec 14-20, Row 7: Dec 21 tx, Row 8: Daily Dec 21, Row 9: Weekly Dec 21-27,
        // Row 10: Monthly 2026-12, Row 11: GRAND TOTAL
        $this->assertSame(['SUBTOTAL HARIAN (2026-12-14)', '2 transaksi', '', 50000], $income[3] ?? null);
        $this->assertSame(['SUBTOTAL HARIAN (2026-12-15)', '1 transaksi', '', 50000], $income[5] ?? null);
        $this->assertSame(['SUBTOTAL MINGGUAN (2026-12-14 s/d 2026-12-20)', '3 transaksi', '', 100000], $income[6] ?? null);
        $this->assertSame(['SUBTOTAL HARIAN (2026-12-21)', '1 transaksi', '', 40000], $income[8] ?? null);
        $this->assertSame(['SUBTOTAL MINGGUAN (2026-12-21 s/d 2026-12-27)', '1 transaksi', '', 40000], $income[9] ?? null);
        $this->assertSame(['SUBTOTAL BULANAN (2026-12)', '4 transaksi', '', 140000], $income[10] ?? null);
        $this->assertSame(['GRAND TOTAL', '4 transaksi', '', 140000], $income[11] ?? null);

        // Verify sheet_row_id points to actual 1-based row numbers in Income tab
        $this->assertSame(2, $tx1->fresh()->sheet_row_id);
        $this->assertSame(3, $tx2->fresh()->sheet_row_id);
        $this->assertSame(5, $tx3->fresh()->sheet_row_id);
        $this->assertSame(8, $tx4->fresh()->sheet_row_id);

        // Verify Income Detail has matching subtotals in columns B, C, L..O
        $detail = $captured['Income Detail'] ?? [];
        $this->assertSame('SUBTOTAL HARIAN (2026-12-14)', $detail[3][1] ?? null);
        $this->assertSame(50000, $detail[3][13] ?? null);
        $this->assertSame('SUBTOTAL MINGGUAN (2026-12-14 s/d 2026-12-20)', $detail[6][1] ?? null);
        $this->assertSame(100000, $detail[6][13] ?? null);
        $this->assertSame('SUBTOTAL BULANAN (2026-12)', $detail[10][1] ?? null);
        $this->assertSame(140000, $detail[10][13] ?? null);
        $this->assertSame('GRAND TOTAL', $detail[11][1] ?? null);
        $this->assertSame(140000, $detail[11][13] ?? null);
    }

    public function test_transaction_upsert_skips_redundant_row_write_and_throttles_summary_tabs(): void
    {
        config()->set('sheets.immediate', true);
        \Illuminate\Support\Facades\Cache::forget('sheets:sales_tabs_throttle');

        $owner = User::factory()->create(['is_active' => true]);
        $owner->assignRole('owner');

        $tx1 = Transaction::withoutEvents(fn () => Transaction::create([
            'invoice_number' => 'INV-20261217-0001',
            'plate_number' => 'B 1111 AAA',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 50000,
            'discount_amount' => 0,
            'total_amount' => 50000,
            'washer_commission' => 0,
            'transaction_at' => now(),
        ]));

        $tx2 = Transaction::withoutEvents(fn () => Transaction::create([
            'invoice_number' => 'INV-20261217-0002',
            'plate_number' => 'B 2222 BBB',
            'cashier_id' => $owner->id,
            'wash_status' => 'completed',
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'subtotal' => 60000,
            'discount_amount' => 0,
            'total_amount' => 60000,
            'washer_commission' => 0,
            'transaction_at' => now()->addSecond(),
        ]));

        $replaceCalls = [];
        $fakeClient = \Mockery::mock(SheetsClientInterface::class);
        $fakeClient->shouldReceive('isEnabled')->andReturn(true);
        $fakeClient->shouldNotReceive('appendRow');
        $fakeClient->shouldNotReceive('updateRow');
        $fakeClient->shouldReceive('replaceTab')->andReturnUsing(function (string $tabName) use (&$replaceCalls): void {
            $replaceCalls[$tabName] = ($replaceCalls[$tabName] ?? 0) + 1;
        });

        $this->app->instance(SheetsClientInterface::class, $fakeClient);
        $service = app(SheetsSyncService::class);

        $service->syncModel($tx1, 'upsert');
        $service->syncModel($tx2, 'upsert');

        // Income & Income Detail updated for both transactions, while summary/sales tabs are throttled to once
        $this->assertSame(2, $replaceCalls['Income'] ?? 0);
        $this->assertSame(2, $replaceCalls['Income Detail'] ?? 0);
        $this->assertSame(1, $replaceCalls['Monthly Summary'] ?? 0);
        $this->assertSame(1, $replaceCalls['Penjualan Harian'] ?? 0);
        $this->assertSame(2, $tx1->fresh()->sheet_row_id);
        $this->assertSame(3, $tx2->fresh()->sheet_row_id);
    }
}
