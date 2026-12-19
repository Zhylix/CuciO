<?php

namespace App\Services\Sheets;

use App\Jobs\Sheets\SyncSheetsSummaryJob;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryUsage;
use App\Models\SheetSyncLog;
use App\Models\Transaction;
use App\Services\ReportService;
use App\Services\SalesReportService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

class SheetsSyncService
{
    public function __construct(
        private readonly SheetsClientInterface $client,
        private readonly SheetsFormatter $formatter,
        private readonly ReportService $reportService,
        private readonly SalesReportService $salesReportService
    ) {}

    public function setup(): void
    {
        $tabs = config('sheets.tabs', []);
        $this->client->ensureTabsExist(array_values($tabs));

        foreach ($tabs as $key => $tabName) {
            $headers = $this->formatter->headersFor($key);
            if ($headers !== []) {
                $this->client->replaceTab($tabName, [$headers]);
            }
        }
    }

    public function check(): array
    {
        return $this->client->checkConnection();
    }

    public function appendRow(string $tabName, array $row): ?int
    {
        return $this->client->appendRow($tabName, $row);
    }

    public function updateRow(string $tabName, int $rowNumber, array $row): void
    {
        $this->client->updateRow($tabName, $rowNumber, $row);
    }

    public function deleteRow(string $tabName, int $rowNumber): void
    {
        $this->client->deleteRow($tabName, $rowNumber);
    }

    public function syncModel(Model $model, string $action = 'upsert', int $retryCount = 0, string $jobName = 'SyncModelToSheetJob'): void
    {
        // Transaction upserts rebuild the grouped Income & Income Detail tabs directly,
        // avoiding a redundant appendRow/updateRow write that would immediately be overwritten.
        if ($model instanceof Transaction && $action === 'upsert') {
            $this->syncIncome($jobName);
            $this->syncIncomeDetail($jobName);

            if ($model->payment_status === 'paid') {
                if (Cache::add('sheets:sales_tabs_throttle', true, 60)) {
                    try {
                        $this->syncMonthlySummary($jobName);
                        $this->syncSalesTabs($jobName);
                    } catch (Throwable) {
                        // Secondary summary/sales tab failures are already logged by executeAndLog
                        // and must not fail the primary transaction sync.
                    }
                } elseif (! config('sheets.immediate', false)) {
                    SyncSheetsSummaryJob::dispatch()
                        ->delay(now()->addSeconds(65))
                        ->onQueue((string) config('sheets.queue', 'sheets'));
                }
            }

            return;
        }

        [$tabName, $row] = $this->resolveTabAndRow($model);

        $log = SheetSyncLog::create([
            'job_name' => $jobName,
            'tab_name' => $tabName,
            'action' => $action,
            'status' => 'pending',
            'rows_affected' => 1,
            'retry_count' => $retryCount,
            'payload' => ['model' => $model::class, 'id' => $model->getKey()],
            'started_at' => now(),
        ]);

        try {
            if ($action === 'delete') {
                if ($model->sheet_row_id) {
                    $this->deleteRow($tabName, (int) $model->sheet_row_id);
                    $model->forceFill(['sheet_row_id' => null])->saveQuietly();
                }
            } elseif ($model->sheet_row_id) {
                $this->updateRow($tabName, (int) $model->sheet_row_id, $row);
            } else {
                $rowId = $this->appendRow($tabName, $row);
                if ($rowId) {
                    $model->forceFill(['sheet_row_id' => $rowId])->saveQuietly();
                }
            }

            $log->update([
                'status' => $this->client->isEnabled() ? 'success' : 'skipped',
                'finished_at' => now(),
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }

        // Sync derived summary/detail tabs after the primary row succeeds so a rate limit
        // on secondary tabs does not mark the primary Income/Expenses row as failed.
        if ($model instanceof Expense) {
            $this->syncExpenses($jobName);
            $this->syncExpenseSummary($jobName);
        }

        if ($model instanceof Transaction && $action === 'delete' && $model->trashed()) {
            $this->syncIncome($jobName);
            $this->syncIncomeDetail($jobName);
            try {
                $this->syncMonthlySummary($jobName);
                $this->syncSalesTabs($jobName);
            } catch (Throwable) {
                // Secondary summary/sales tab failures are already logged by executeAndLog.
            }
        }
    }

    public function syncIncome(string $jobName = 'SyncIncomeSheetJob'): int
    {
        $tabName = config('sheets.tabs.income', 'Income');
        $rows = $this->buildGroupedIncomeRows(detailed: false, updateSheetRowIds: true);

        return $this->executeAndLog($jobName, $tabName, 'replace', $rows);
    }

    public function syncIncomeDetail(string $jobName = 'SyncIncomeDetailSheetJob'): int
    {
        $tabName = config('sheets.tabs.income_detail', 'Income Detail');
        $rows = $this->buildGroupedIncomeRows(detailed: true, updateSheetRowIds: false);

        return $this->executeAndLog($jobName, $tabName, 'replace', $rows);
    }

    /**
     * Build Income or Income Detail rows with automatic daily, weekly, monthly, and grand subtotals.
     *
     * @return array<int, array<int, scalar|null>>
     */
    private function buildGroupedIncomeRows(bool $detailed, bool $updateSheetRowIds): array
    {
        $rows = [$this->formatter->headersFor($detailed ? 'income_detail' : 'income')];

        $transactions = Transaction::with(['items', 'customer', 'vehicleType', 'washer', 'cashier'])
            ->orderBy('transaction_at')
            ->orderBy('id')
            ->get();

        if ($transactions->isEmpty()) {
            return $rows;
        }

        $emptyStats = fn (): array => [
            'count' => 0,
            'subtotal' => 0,
            'discount' => 0,
            'total' => 0,
            'commission' => 0,
        ];

        $dayStats = $emptyStats();
        $weekStats = $emptyStats();
        $monthStats = $emptyStats();
        $grandStats = $emptyStats();

        $totalCount = $transactions->count();

        for ($i = 0; $i < $totalCount; $i++) {
            /** @var Transaction $tx */
            $tx = $transactions[$i];
            $txAt = ($tx->transaction_at ?? $tx->created_at ?? now())->copy()->timezone('Asia/Jakarta');

            $dayKey = $txAt->format('Y-m-d');
            $weekStart = $txAt->copy()->startOfWeek();
            $weekKey = $weekStart->format('Y-m-d');
            $weekLabel = $weekStart->format('Y-m-d').' s/d '.$txAt->copy()->endOfWeek()->format('Y-m-d');
            $monthKey = $txAt->format('Y-m');

            $rows[] = $detailed
                ? $this->formatter->formatIncomeDetail($tx)
                : $this->formatter->formatIncome($tx);

            if ($updateSheetRowIds) {
                $tx->forceFill(['sheet_row_id' => count($rows)])->saveQuietly();
            }

            foreach ([&$dayStats, &$weekStats, &$monthStats, &$grandStats] as &$bucket) {
                $bucket['count']++;
                $bucket['subtotal'] += (int) $tx->subtotal;
                $bucket['discount'] += (int) $tx->discount_amount;
                $bucket['total'] += (int) $tx->total_amount;
                $bucket['commission'] += (int) $tx->washer_commission;
            }
            unset($bucket);

            $nextTx = $transactions[$i + 1] ?? null;
            $nextAt = $nextTx
                ? ($nextTx->transaction_at ?? $nextTx->created_at ?? now())->copy()->timezone('Asia/Jakarta')
                : null;

            $dayChanged = $nextAt === null || $nextAt->format('Y-m-d') !== $dayKey;
            $weekChanged = $nextAt === null || $nextAt->copy()->startOfWeek()->format('Y-m-d') !== $weekKey;
            $monthChanged = $nextAt === null || $nextAt->format('Y-m') !== $monthKey;

            if ($dayChanged) {
                $rows[] = $this->formatIncomeSubtotalRow($detailed, "SUBTOTAL HARIAN ({$dayKey})", $dayStats);
                $dayStats = $emptyStats();
            }

            if ($weekChanged) {
                $rows[] = $this->formatIncomeSubtotalRow($detailed, "SUBTOTAL MINGGUAN ({$weekLabel})", $weekStats);
                $weekStats = $emptyStats();
            }

            if ($monthChanged) {
                $rows[] = $this->formatIncomeSubtotalRow($detailed, "SUBTOTAL BULANAN ({$monthKey})", $monthStats);
                $monthStats = $emptyStats();
            }
        }

        $rows[] = $this->formatIncomeSubtotalRow($detailed, 'GRAND TOTAL', $grandStats);

        return $rows;
    }

    /**
     * @param  array{count:int,subtotal:int,discount:int,total:int,commission:int}  $stats
     * @return array<int, scalar|null>
     */
    private function formatIncomeSubtotalRow(bool $detailed, string $label, array $stats): array
    {
        $countLabel = $stats['count'].' transaksi';

        if (! $detailed) {
            return [
                $label,
                $countLabel,
                '',
                $stats['total'],
            ];
        }

        return [
            '',
            $label,
            $countLabel,
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            $stats['subtotal'],
            $stats['discount'],
            $stats['total'],
            $stats['commission'],
        ];
    }

    public function syncExpenses(string $jobName = 'SyncExpensesSheetJob'): int
    {
        $tabName = config('sheets.tabs.expenses', 'Expenses');
        $expenseHeaders = $this->formatter->headersFor('expenses');
        $summaryHeaders = $this->formatter->headersFor('expense_summary');

        $expenseRows = [];
        $rowIndex = 2;

        Expense::with(['user', 'expenseCategory'])
            ->orderBy('expense_date')
            ->chunk(200, function ($chunk) use (&$expenseRows, &$rowIndex): void {
                foreach ($chunk as $expense) {
                    $expenseRows[] = $this->formatter->formatExpense($expense);
                    $expense->forceFill(['sheet_row_id' => $rowIndex++])->saveQuietly();
                }
            });

        $subtotals = $this->getExpenseCategorySubtotals();
        $summaryRows = $this->formatter->formatExpenseCategorySummaryRows($subtotals);
        $emptyExpenseCols = array_fill(0, count($expenseHeaders), '');

        // Append per-category subtotal & grand total rows below the main expense table (aligned to Amount column E)
        if ($expenseRows !== [] && $subtotals->isNotEmpty()) {
            $expenseRows[] = $emptyExpenseCols;
            $expenseRows[] = ['', '', 'SUBTOTAL PER CATEGORY', 'Category (Items)', 'Subtotal (IDR)', '', '', ''];

            foreach ($subtotals as $item) {
                $expenseRows[] = [
                    '',
                    '',
                    $item['code'],
                    $item['name'].' ('.$item['count'].' item)',
                    $item['subtotal'],
                    '',
                    '',
                    '',
                ];
            }

            $expenseRows[] = [
                '',
                '',
                '',
                'TOTAL ('.$subtotals->sum('count').' item)',
                (int) $subtotals->sum('subtotal'),
                '',
                '',
                '',
            ];
        }

        $totalDataRows = max(count($expenseRows), count($summaryRows));

        $rows = [array_merge($expenseHeaders, [''], $summaryHeaders)];

        for ($i = 0; $i < $totalDataRows; $i++) {
            $left = $expenseRows[$i] ?? $emptyExpenseCols;
            $right = $summaryRows[$i] ?? [];
            $rows[] = $right !== [] ? array_merge($left, [''], $right) : $left;
        }

        return $this->executeAndLog($jobName, $tabName, 'replace', $rows);
    }

    public function syncInventoryPurchases(string $jobName = 'SyncInventoryPurchasesJob'): int
    {
        $tabName = config('sheets.tabs.inventory_purchases', 'Inventory Purchases');
        $rows = [$this->formatter->headersFor('inventory_purchases')];
        $rowIndex = 2;

        InventoryPurchase::with(['inventoryItem', 'supplier', 'user'])
            ->orderBy('purchase_date')
            ->chunk(200, function ($chunk) use (&$rows, &$rowIndex): void {
                foreach ($chunk as $purchase) {
                    $rows[] = $this->formatter->formatInventoryPurchase($purchase);
                    $purchase->forceFill(['sheet_row_id' => $rowIndex++])->saveQuietly();
                }
            });

        return $this->executeAndLog($jobName, $tabName, 'replace', $rows);
    }

    public function syncInventoryUsage(string $jobName = 'SyncInventoryUsageJob'): int
    {
        $tabName = config('sheets.tabs.inventory_usage', 'Inventory Usage');
        $rows = [$this->formatter->headersFor('inventory_usage')];
        $rowIndex = 2;

        InventoryUsage::with(['inventoryItem', 'user'])
            ->orderBy('usage_date')
            ->chunk(200, function ($chunk) use (&$rows, &$rowIndex): void {
                foreach ($chunk as $usage) {
                    $rows[] = $this->formatter->formatInventoryUsage($usage);
                    $usage->forceFill(['sheet_row_id' => $rowIndex++])->saveQuietly();
                }
            });

        return $this->executeAndLog($jobName, $tabName, 'replace', $rows);
    }

    public function syncStockBalance(string $jobName = 'SyncStockBalanceJob'): int
    {
        $tabName = config('sheets.tabs.stock_balance', 'Stock Balance');
        $rows = [$this->formatter->headersFor('stock_balance')];
        $rowIndex = 2;

        InventoryItem::with('supplier')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->each(function (InventoryItem $item) use (&$rows, &$rowIndex): void {
                $rows[] = $this->formatter->formatStockBalance($item);
                $item->forceFill(['sheet_row_id' => $rowIndex++])->saveQuietly();
            });

        return $this->executeAndLog($jobName, $tabName, 'replace', $rows);
    }

    public function syncMonthlySummary(string $jobName = 'SyncMonthlySummaryJob'): int
    {
        $tabName = config('sheets.tabs.monthly_summary', 'Monthly Summary');
        $rows = array_merge(
            [$this->formatter->headersFor('monthly_summary')],
            $this->formatter->formatMonthlyRows($this->reportService->getMonthlyRows(12))
        );

        return $this->executeAndLog($jobName, $tabName, 'summary', $rows);
    }

    public function syncSalesDaily(string $jobName = 'SyncSalesDailyJob'): int
    {
        return $this->syncSalesTab('sales_daily', 'Penjualan Harian', $this->salesReportService->getDailyRows(60), $jobName);
    }

    public function syncSalesWeekly(string $jobName = 'SyncSalesWeeklyJob'): int
    {
        return $this->syncSalesTab('sales_weekly', 'Penjualan Mingguan', $this->salesReportService->getWeeklyRows(26), $jobName);
    }

    public function syncSalesMonthly(string $jobName = 'SyncSalesMonthlyJob'): int
    {
        return $this->syncSalesTab('sales_monthly', 'Penjualan Bulanan', $this->salesReportService->getMonthlyRows(12), $jobName);
    }

    public function syncSalesComparison(string $jobName = 'SyncSalesComparisonJob'): int
    {
        $tabName = config('sheets.tabs.sales_comparison', 'Perbandingan Sales');
        $rows = array_merge(
            [$this->formatter->headersFor('sales_comparison')],
            $this->formatter->formatSalesComparisonRows($this->salesReportService->getComparisons())
        );

        return $this->executeAndLog($jobName, $tabName, 'summary', $rows);
    }

    public function syncSalesTabs(string $jobName = 'SyncSalesTabsJob'): void
    {
        $this->syncSalesDaily($jobName);
        $this->syncSalesWeekly($jobName);
        $this->syncSalesMonthly($jobName);
        $this->syncSalesComparison($jobName);
    }

    private function syncSalesTab(string $key, string $default, Collection $data, string $jobName): int
    {
        $rows = array_merge([$this->formatter->headersFor($key)], $this->formatter->formatSalesRows($data));

        return $this->executeAndLog($jobName, config("sheets.tabs.$key", $default), 'summary', $rows);
    }

    public function syncExpenseSummary(string $jobName = 'SyncExpenseSummaryJob'): int
    {
        $tabName = config('sheets.tabs.expense_summary', 'Expense Summary');
        $rows = array_merge(
            [$this->formatter->headersFor('expense_summary')],
            $this->formatter->formatExpenseCategorySummaryRows($this->getExpenseCategorySubtotals())
        );

        return $this->executeAndLog($jobName, $tabName, 'summary', $rows);
    }

    public function syncSummariesAndBalance(string $jobName = 'SyncSheetsSummaryJob'): void
    {
        $this->syncStockBalance($jobName);
        $this->syncMonthlySummary($jobName);
        $this->syncExpenseSummary($jobName);
        $this->syncSalesTabs($jobName);
    }

    public function rebuildAll(string $jobName = 'RebuildSheetsJob'): void
    {
        $this->client->ensureTabsExist(array_values(config('sheets.tabs', [])));
        $this->syncIncome($jobName);
        $this->syncIncomeDetail($jobName);
        $this->syncExpenses($jobName);
        $this->syncExpenseSummary($jobName);
        $this->syncInventoryPurchases($jobName);
        $this->syncInventoryUsage($jobName);
        $this->syncStockBalance($jobName);
        $this->syncMonthlySummary($jobName);
        $this->syncSalesTabs($jobName);
    }

    private function getExpenseCategorySubtotals(): Collection
    {
        $rows = Expense::query()
            ->selectRaw('expense_category_id, category, COUNT(*) as items_count, SUM(amount) as subtotal')
            ->groupBy('expense_category_id', 'category')
            ->orderByDesc('subtotal')
            ->get();

        $categories = ExpenseCategory::withTrashed()
            ->whereIn('id', $rows->pluck('expense_category_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        return $rows->map(function (Expense $row) use ($categories): array {
            $cat = $row->expense_category_id ? $categories->get($row->expense_category_id) : null;

            return [
                'code' => $cat?->code ?? strtoupper((string) $row->category),
                'name' => $cat?->name ?? ucfirst((string) $row->category),
                'count' => (int) $row->items_count,
                'subtotal' => (int) $row->subtotal,
            ];
        });
    }

    private function resolveTabAndRow(Model $model): array
    {
        return match (true) {
            $model instanceof Transaction => [
                config('sheets.tabs.income', 'Income'),
                $this->formatter->formatIncome($model->loadMissing(['items', 'customer', 'vehicleType', 'washer', 'cashier'])),
            ],
            $model instanceof Expense => [
                config('sheets.tabs.expenses', 'Expenses'),
                $this->formatter->formatExpense($model->loadMissing(['user', 'expenseCategory'])),
            ],
            $model instanceof InventoryPurchase => [
                config('sheets.tabs.inventory_purchases', 'Inventory Purchases'),
                $this->formatter->formatInventoryPurchase($model->loadMissing(['inventoryItem', 'supplier', 'user'])),
            ],
            $model instanceof InventoryUsage => [
                config('sheets.tabs.inventory_usage', 'Inventory Usage'),
                $this->formatter->formatInventoryUsage($model->loadMissing(['inventoryItem', 'user'])),
            ],
            $model instanceof InventoryItem => [
                config('sheets.tabs.stock_balance', 'Stock Balance'),
                $this->formatter->formatStockBalance($model->loadMissing(['supplier'])),
            ],
            default => throw new \InvalidArgumentException('Unsupported model for sheet sync: '.$model::class),
        };
    }

    private function executeAndLog(string $jobName, string $tabName, string $action, array $rows): int
    {
        $log = SheetSyncLog::create([
            'job_name' => $jobName,
            'tab_name' => $tabName,
            'action' => $action,
            'status' => 'pending',
            'rows_affected' => max(0, count($rows) - 1),
            'started_at' => now(),
        ]);

        try {
            $this->client->replaceTab($tabName, $rows);

            $log->update([
                'status' => $this->client->isEnabled() ? 'success' : 'skipped',
                'finished_at' => now(),
            ]);

            return max(0, count($rows) - 1);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'finished_at' => now(),
            ]);

            throw $e;
        }
    }
}
