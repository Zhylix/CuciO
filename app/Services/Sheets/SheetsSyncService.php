<?php

namespace App\Services\Sheets;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryUsage;
use App\Models\SheetSyncLog;
use App\Models\Transaction;
use App\Services\ReportService;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class SheetsSyncService
{
    public function __construct(
        private readonly SheetsClientInterface $client,
        private readonly SheetsFormatter $formatter,
        private readonly ReportService $reportService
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
    }

    public function syncIncome(string $jobName = 'SyncIncomeSheetJob'): int
    {
        $tabName = config('sheets.tabs.income', 'Income');
        $rows = [$this->formatter->headersFor('income')];
        $rowIndex = 2;

        Transaction::with(['items', 'customer', 'vehicleType', 'washer', 'cashier'])
            ->orderBy('transaction_at')
            ->chunk(200, function ($chunk) use (&$rows, &$rowIndex): void {
                foreach ($chunk as $tx) {
                    $rows[] = $this->formatter->formatIncome($tx);
                    $tx->forceFill(['sheet_row_id' => $rowIndex++])->saveQuietly();
                }
            });

        return $this->executeAndLog($jobName, $tabName, 'replace', $rows);
    }

    public function syncExpenses(string $jobName = 'SyncExpensesSheetJob'): int
    {
        $tabName = config('sheets.tabs.expenses', 'Expenses');
        $rows = [$this->formatter->headersFor('expenses')];
        $rowIndex = 2;

        Expense::with(['user', 'expenseCategory'])
            ->orderBy('expense_date')
            ->chunk(200, function ($chunk) use (&$rows, &$rowIndex): void {
                foreach ($chunk as $expense) {
                    $rows[] = $this->formatter->formatExpense($expense);
                    $expense->forceFill(['sheet_row_id' => $rowIndex++])->saveQuietly();
                }
            });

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

    public function syncSummariesAndBalance(string $jobName = 'SyncSheetsSummaryJob'): void
    {
        $this->syncStockBalance($jobName);
        $this->syncMonthlySummary($jobName);
    }

    public function rebuildAll(string $jobName = 'RebuildSheetsJob'): void
    {
        $this->client->ensureTabsExist(array_values(config('sheets.tabs', [])));
        $this->syncIncome($jobName);
        $this->syncExpenses($jobName);
        $this->syncInventoryPurchases($jobName);
        $this->syncInventoryUsage($jobName);
        $this->syncStockBalance($jobName);
        $this->syncMonthlySummary($jobName);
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
            default => throw new \InvalidArgumentException('Unsupported model for sheet sync: ' . $model::class),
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
