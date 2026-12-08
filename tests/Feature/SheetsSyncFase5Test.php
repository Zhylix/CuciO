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
}
