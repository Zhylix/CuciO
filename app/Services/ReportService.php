<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Support\Currency;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const REPORT_TYPES = [
        'daily_income' => 'Daily Income Report',
        'monthly_income' => 'Monthly Income Report',
        'expenses' => 'Expense Report',
        'profit_loss' => 'Profit & Loss',
        'inventory_movement' => 'Inventory Movement',
        'stock_balance' => 'Stock Balance',
    ];

    public function getDashboardStats(): array
    {
        $now = now('Asia/Jakarta');

        return [
            'today' => $this->periodMetrics($now->copy()->startOfDay(), $now->copy()->endOfDay()),
            'week' => $this->periodMetrics($now->copy()->startOfWeek(), $now->copy()->endOfWeek()),
            'month' => $this->periodMetrics($now->copy()->startOfMonth(), $now->copy()->endOfMonth()),
            'chart_30_days' => $this->getDailyRows(30),
            'top_services' => $this->getTopServices($now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 5),
        ];
    }

    public function getReportDataset(string $type, Carbon $start, Carbon $end): array
    {
        return match ($type) {
            'daily_income' => $this->dailyIncomeDataset($start, $end),
            'monthly_income' => $this->monthlyIncomeDataset($start, $end),
            'expenses' => $this->expensesDataset($start, $end),
            'profit_loss' => $this->profitLossDataset($start, $end),
            'inventory_movement' => $this->inventoryMovementDataset($start, $end),
            'stock_balance' => $this->stockBalanceDataset(),
            default => $this->dailyIncomeDataset($start, $end),
        };
    }

    public function getSummary(Carbon $start, Carbon $end): array
    {
        $paidTransactions = Transaction::query()
            ->whereBetween('transaction_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->where('payment_status', 'paid');

        $allTransactionsCount = Transaction::query()
            ->whereBetween('transaction_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->count();

        $totals = (clone $paidTransactions)->selectRaw(
            'COUNT(*) as paid_count,
            COALESCE(SUM(subtotal), 0) as gross_revenue,
            COALESCE(SUM(discount_amount), 0) as total_discount,
            COALESCE(SUM(total_amount), 0) as net_revenue,
            COALESCE(SUM(washer_commission), 0) as total_commission'
        )->first();

        $totalExpenses = (int) Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        $netRevenue = (int) ($totals->net_revenue ?? 0);
        $totalCommission = (int) ($totals->total_commission ?? 0);
        $netProfit = $netRevenue - $totalExpenses - $totalCommission;

        $expenseBreakdown = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('category')
            ->selectRaw('category, SUM(amount) as total')
            ->orderByDesc('total')
            ->get();

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_transactions' => $allTransactionsCount,
            'paid_transactions' => (int) ($totals->paid_count ?? 0),
            'gross_revenue' => (int) ($totals->gross_revenue ?? 0),
            'total_discount' => (int) ($totals->total_discount ?? 0),
            'net_revenue' => $netRevenue,
            'total_expenses' => $totalExpenses,
            'washer_commissions' => $totalCommission,
            'net_profit' => $netProfit,
            'top_services' => $this->getTopServices($start, $end, 10),
            'expense_breakdown' => $expenseBreakdown,
        ];
    }

    public function getDailyRows(int $days = 30, ?Carbon $startOverride = null, ?Carbon $endOverride = null): Collection
    {
        $start = ($startOverride ?? now()->subDays($days - 1))->copy()->startOfDay();
        $end = ($endOverride ?? now())->copy()->endOfDay();
        $totalDays = max(1, (int) $start->diffInDays($end) + 1);

        $txByDay = Transaction::query()
            ->whereBetween('transaction_at', [$start, $end])
            ->where('payment_status', 'paid')
            ->selectRaw('DATE(transaction_at) as dt, COUNT(*) as tx_count, SUM(subtotal) as gross, SUM(discount_amount) as discount, SUM(total_amount) as revenue, SUM(washer_commission) as commission')
            ->groupBy(DB::raw('DATE(transaction_at)'))
            ->get()
            ->keyBy('dt');

        $expByDay = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('expense_date as dt, SUM(amount) as expenses')
            ->groupBy('expense_date')
            ->get()
            ->keyBy('dt');

        $rows = collect();
        for ($i = 0; $i < $totalDays; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $tx = $txByDay->get($date);
            $exp = $expByDay->get($date);

            $revenue = (int) ($tx->revenue ?? 0);
            $commission = (int) ($tx->commission ?? 0);
            $expenses = (int) ($exp->expenses ?? 0);

            $rows->push([
                'date' => $date,
                'transactions' => (int) ($tx->tx_count ?? 0),
                'gross_revenue' => (int) ($tx->gross ?? 0),
                'discount' => (int) ($tx->discount ?? 0),
                'net_revenue' => $revenue,
                'expenses' => $expenses,
                'washer_commissions' => $commission,
                'net_profit' => $revenue - $expenses - $commission,
            ]);
        }

        return $rows;
    }

    public function getMonthlyRows(int $months = 12): Collection
    {
        $start = now()->subMonths($months - 1)->startOfMonth();
        $end = now()->endOfMonth();

        $txByMonth = Transaction::query()
            ->whereBetween('transaction_at', [$start, $end])
            ->where('payment_status', 'paid')
            ->selectRaw("DATE_FORMAT(transaction_at, '%Y-%m') as ym, COUNT(*) as tx_count, SUM(subtotal) as gross, SUM(discount_amount) as discount, SUM(total_amount) as revenue, SUM(washer_commission) as commission")
            ->groupBy(DB::raw("DATE_FORMAT(transaction_at, '%Y-%m')"))
            ->get()
            ->keyBy('ym');

        $expByMonth = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("DATE_FORMAT(expense_date, '%Y-%m') as ym, SUM(amount) as expenses")
            ->groupBy(DB::raw("DATE_FORMAT(expense_date, '%Y-%m')"))
            ->get()
            ->keyBy('ym');

        $rows = collect();
        for ($i = 0; $i < $months; $i++) {
            $ym = $start->copy()->addMonths($i)->format('Y-m');
            $tx = $txByMonth->get($ym);
            $exp = $expByMonth->get($ym);

            $revenue = (int) ($tx->revenue ?? 0);
            $commission = (int) ($tx->commission ?? 0);
            $expenses = (int) ($exp->expenses ?? 0);

            $rows->push([
                'month' => $ym,
                'transactions' => (int) ($tx->tx_count ?? 0),
                'gross_revenue' => (int) ($tx->gross ?? 0),
                'discount' => (int) ($tx->discount ?? 0),
                'net_revenue' => $revenue,
                'expenses' => $expenses,
                'washer_commissions' => $commission,
                'net_profit' => $revenue - $expenses - $commission,
            ]);
        }

        return $rows;
    }

    public function getLowStockItems(): Collection
    {
        return InventoryItem::query()
            ->where('is_active', true)
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->orderBy('current_stock')
            ->get();
    }

    private function periodMetrics(Carbon $start, Carbon $end): array
    {
        $revenue = (int) Transaction::query()
            ->whereBetween('transaction_at', [$start, $end])
            ->where('payment_status', 'paid')
            ->sum('total_amount');

        $expenses = (int) Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        return [
            'revenue' => $revenue,
            'expenses' => $expenses,
            'profit' => $revenue - $expenses,
        ];
    }

    private function getTopServices(Carbon $start, Carbon $end, int $limit = 5): Collection
    {
        return TransactionItem::query()
            ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
            ->whereNull('transactions.deleted_at')
            ->where('transactions.payment_status', 'paid')
            ->whereBetween('transactions.transaction_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->groupBy('transaction_items.service_name')
            ->selectRaw('transaction_items.service_name, SUM(transaction_items.quantity) as qty_sold, SUM(transaction_items.subtotal) as revenue')
            ->orderByDesc('revenue')
            ->limit($limit)
            ->get();
    }

    private function dailyIncomeDataset(Carbon $start, Carbon $end): array
    {
        $rows = $this->getDailyRows(30, $start, $end)->map(fn (array $row) => [
            $row['date'],
            $row['transactions'],
            Currency::idr($row['gross_revenue']),
            Currency::idr($row['discount']),
            Currency::idr($row['net_revenue']),
        ])->all();

        return [
            'title' => 'Daily Income Report',
            'headers' => ['Date', 'Paid Transactions', 'Gross Revenue (IDR)', 'Discount (IDR)', 'Net Revenue (IDR)'],
            'rows' => $rows,
        ];
    }

    private function monthlyIncomeDataset(Carbon $start, Carbon $end): array
    {
        $rows = $this->getMonthlyRows(12)->map(fn (array $row) => [
            $row['month'],
            $row['transactions'],
            Currency::idr($row['gross_revenue']),
            Currency::idr($row['discount']),
            Currency::idr($row['net_revenue']),
        ])->all();

        return [
            'title' => 'Monthly Income Report',
            'headers' => ['Month', 'Paid Transactions', 'Gross Revenue (IDR)', 'Discount (IDR)', 'Net Revenue (IDR)'],
            'rows' => $rows,
        ];
    }

    private function expensesDataset(Carbon $start, Carbon $end): array
    {
        $rows = Expense::with(['expenseCategory', 'user'])
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('expense_date')
            ->get()
            ->map(fn (Expense $e) => [
                $e->expense_date?->format('Y-m-d'),
                $e->expenseCategory?->name ?? ucfirst($e->category),
                $e->description,
                strtoupper($e->payment_method),
                $e->paid_by ?? $e->user?->name ?? '-',
                Currency::idr($e->amount),
            ])
            ->all();

        return [
            'title' => 'Expense Report',
            'headers' => ['Date', 'Category', 'Description', 'Payment Method', 'Paid By', 'Amount (IDR)'],
            'rows' => $rows,
        ];
    }

    private function profitLossDataset(Carbon $start, Carbon $end): array
    {
        $summary = $this->getSummary($start, $end);

        return [
            'title' => 'Profit & Loss',
            'headers' => ['Metric', 'Amount (IDR)'],
            'rows' => [
                ['Gross Revenue', Currency::idr($summary['gross_revenue'])],
                ['Total Discounts', Currency::idr($summary['total_discount'])],
                ['Net Revenue', Currency::idr($summary['net_revenue'])],
                ['Total Expenses', Currency::idr($summary['total_expenses'])],
                ['Washer Commissions', Currency::idr($summary['washer_commissions'])],
                ['Net Profit', Currency::idr($summary['net_profit'])],
            ],
        ];
    }

    private function inventoryMovementDataset(Carbon $start, Carbon $end): array
    {
        $rows = StockMovement::with(['inventoryItem', 'user'])
            ->whereBetween('moved_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->orderBy('moved_at')
            ->get()
            ->map(fn (StockMovement $m) => [
                $m->moved_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                $m->inventoryItem?->sku ?? '-',
                $m->inventoryItem?->name ?? '-',
                ucfirst($m->type),
                (float) $m->quantity_change,
                (float) $m->stock_before,
                (float) $m->stock_after,
                $m->notes ?? '-',
            ])
            ->all();

        return [
            'title' => 'Inventory Movement',
            'headers' => ['Date (WIB)', 'SKU', 'Item Name', 'Type', 'Qty Change', 'Before', 'After', 'Notes'],
            'rows' => $rows,
        ];
    }

    private function stockBalanceDataset(): array
    {
        $rows = InventoryItem::with('supplier')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (InventoryItem $item) => [
                $item->sku,
                $item->name,
                $item->unit,
                (float) $item->current_stock,
                (float) $item->min_stock,
                $item->isLowStock() ? 'Low Stock' : 'In Stock',
                Currency::idr($item->unit_cost),
                Currency::idr((float) $item->current_stock * (int) $item->unit_cost),
            ])
            ->all();

        return [
            'title' => 'Stock Balance',
            'headers' => ['SKU', 'Item Name', 'Unit', 'Current Stock', 'Min Stock', 'Status', 'Unit Cost (IDR)', 'Stock Value (IDR)'],
            'rows' => $rows,
        ];
    }
}
