<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\Washer;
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
        'washer_commissions' => 'Washer Commissions',
        'inventory_movement' => 'Inventory Movement',
        'stock_balance' => 'Stock Balance',
    ];

    public static function localizedReportTypes(): array
    {
        $types = [];
        foreach (array_keys(self::REPORT_TYPES) as $key) {
            $types[$key] = __('reports.report_types.' . $key);
        }

        return $types;
    }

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

    public function getReportDataset(string $type, Carbon $start, Carbon $end, ?int $washerId = null, ?array $precomputedSummary = null): array
    {
        return match ($type) {
            'daily_income' => $this->dailyIncomeDataset($start, $end),
            'monthly_income' => $this->monthlyIncomeDataset($start, $end),
            'expenses' => $this->expensesDataset($start, $end),
            'profit_loss' => $this->profitLossDataset($start, $end, $precomputedSummary),
            'washer_commissions' => $this->washerCommissionsDataset($start, $end, $washerId),
            'inventory_movement' => $this->inventoryMovementDataset($start, $end),
            'stock_balance' => $this->stockBalanceDataset(),
            default => $this->dailyIncomeDataset($start, $end),
        };
    }

    public function getWasherCommissions(Carbon $start, Carbon $end, ?int $washerId = null): array
    {
        $transactions = Transaction::with('items')
            ->whereBetween('transaction_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->get();

        $buckets = [];

        $initBucket = static function (int $wId) use (&$buckets): void {
            if (! isset($buckets[$wId])) {
                $buckets[$wId] = [
                    'paid_transactions' => 0,
                    'paid_revenue' => 0,
                    'paid_commission' => 0,
                    'unpaid_transactions' => 0,
                    'unpaid_commission' => 0,
                ];
            }
        };

        foreach ($transactions as $tx) {
            $isPaid = $tx->payment_status === 'paid';
            $itemWashers = $tx->items->filter(fn (TransactionItem $item) => $item->washer_id !== null);

            if ($itemWashers->isNotEmpty()) {
                $txSubtotal = max(0, (int) $tx->subtotal);
                $txTotal = max(0, (int) $tx->total_amount);
                $countedTxForWasher = [];

                foreach ($itemWashers as $item) {
                    $wId = (int) $item->washer_id;
                    if ($washerId !== null && $wId !== $washerId) {
                        continue;
                    }

                    $initBucket($wId);
                    $netShare = $txSubtotal > 0
                        ? (int) round(((int) $item->subtotal / $txSubtotal) * $txTotal)
                        : 0;
                    $itemCommission = (int) $item->commission_amount;

                    if ($isPaid) {
                        if (! isset($countedTxForWasher[$wId])) {
                            $buckets[$wId]['paid_transactions']++;
                            $countedTxForWasher[$wId] = true;
                        }
                        $buckets[$wId]['paid_revenue'] += $netShare;
                        $buckets[$wId]['paid_commission'] += $itemCommission;
                    } else {
                        if (! isset($countedTxForWasher[$wId])) {
                            $buckets[$wId]['unpaid_transactions']++;
                            $countedTxForWasher[$wId] = true;
                        }
                        $buckets[$wId]['unpaid_commission'] += $itemCommission;
                    }
                }
            } elseif ($tx->washer_id !== null) {
                $wId = (int) $tx->washer_id;
                if ($washerId !== null && $wId !== $washerId) {
                    continue;
                }

                $initBucket($wId);
                if ($isPaid) {
                    $buckets[$wId]['paid_transactions']++;
                    $buckets[$wId]['paid_revenue'] += (int) $tx->total_amount;
                    $buckets[$wId]['paid_commission'] += (int) $tx->washer_commission;
                } else {
                    $buckets[$wId]['unpaid_transactions']++;
                    $buckets[$wId]['unpaid_commission'] += (int) $tx->washer_commission;
                }
            }
        }

        $washers = Washer::withTrashed()
            ->when($washerId !== null, fn ($q) => $q->where('id', $washerId))
            ->whereIn('id', array_keys($buckets))
            ->orderBy('name')
            ->get();

        $rows = $washers->map(function (Washer $washer) use ($buckets): array {
            $stat = $buckets[$washer->id] ?? [];

            return [
                'washer_id' => $washer->id,
                'washer_name' => $washer->name,
                'commission_type' => $washer->commission_type,
                'commission_value' => (int) $washer->commission_value,
                'paid_transactions' => (int) ($stat['paid_transactions'] ?? 0),
                'paid_revenue' => (int) ($stat['paid_revenue'] ?? 0),
                'paid_commission' => (int) ($stat['paid_commission'] ?? 0),
                'unpaid_transactions' => (int) ($stat['unpaid_transactions'] ?? 0),
                'unpaid_commission' => (int) ($stat['unpaid_commission'] ?? 0),
            ];
        })->values();

        return [
            'rows' => $rows,
            'totals' => [
                'paid_transactions' => (int) $rows->sum('paid_transactions'),
                'paid_revenue' => (int) $rows->sum('paid_revenue'),
                'paid_commission' => (int) $rows->sum('paid_commission'),
                'unpaid_transactions' => (int) $rows->sum('unpaid_transactions'),
                'unpaid_commission' => (int) $rows->sum('unpaid_commission'),
            ],
        ];
    }

    public function getSummary(Carbon $start, Carbon $end): array
    {
        $periodStart = $start->copy()->startOfDay();
        $periodEnd = $end->copy()->endOfDay();

        $allTransactionsCount = Transaction::query()
            ->whereBetween('transaction_at', [$periodStart, $periodEnd])
            ->count();

        $financials = $this->calculatePeriodFinancials($periodStart, $periodEnd);

        // Exclude commission payout expenses from operational expense breakdown in P&L
        // because washer commissions are already accrued from transactions.washer_commission.
        $expenseBreakdown = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->where('is_commission_payout', false)
            ->groupBy('category')
            ->selectRaw('category, SUM(amount) as total')
            ->orderByDesc('total')
            ->get();

        $unpaidCompleted = Transaction::query()
            ->whereBetween('transaction_at', [$periodStart, $periodEnd])
            ->where('wash_status', 'completed')
            ->where('payment_status', 'unpaid')
            ->selectRaw('COUNT(*) as unpaid_count, COALESCE(SUM(total_amount), 0) as unpaid_amount')
            ->first();

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_transactions' => $allTransactionsCount,
            'paid_transactions' => $financials['paid_transactions'],
            'gross_revenue' => $financials['gross_revenue'],
            'total_discount' => $financials['total_discount'],
            'net_revenue' => $financials['net_revenue'],
            'total_expenses' => $financials['total_expenses'],
            'washer_commissions' => $financials['washer_commissions'],
            'commission_payouts' => $financials['commission_payouts'],
            'commission_outstanding' => max(0, $financials['washer_commissions'] - $financials['commission_payouts']),
            'net_profit' => $financials['net_profit'],
            'unpaid_completed_count' => (int) ($unpaidCompleted->unpaid_count ?? 0),
            'unpaid_completed_amount' => (int) ($unpaidCompleted->unpaid_amount ?? 0),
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
            ->where('is_commission_payout', false)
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

    public function getMonthlyRows(int $months = 12, ?Carbon $startOverride = null, ?Carbon $endOverride = null): Collection
    {
        $start = ($startOverride ?? now()->subMonths($months - 1))->copy()->startOfMonth();
        $end = ($endOverride ?? now())->copy()->endOfMonth();

        // DB-agnostic monthly aggregation via SQL daily rollup (works on both MySQL and SQLite)
        $txDaily = Transaction::query()
            ->whereBetween('transaction_at', [$start, $end])
            ->where('payment_status', 'paid')
            ->selectRaw('DATE(transaction_at) as dt, COUNT(*) as tx_count, COALESCE(SUM(subtotal), 0) as gross, COALESCE(SUM(discount_amount), 0) as discount, COALESCE(SUM(total_amount), 0) as revenue, COALESCE(SUM(washer_commission), 0) as commission')
            ->groupBy(DB::raw('DATE(transaction_at)'))
            ->get();

        $txByMonth = [];
        foreach ($txDaily as $row) {
            $ym = substr((string) ($row->dt ?? ''), 0, 7);
            if ($ym === '') {
                continue;
            }
            $txByMonth[$ym] ??= ['count' => 0, 'gross' => 0, 'discount' => 0, 'revenue' => 0, 'commission' => 0];
            $txByMonth[$ym]['count'] += (int) $row->tx_count;
            $txByMonth[$ym]['gross'] += (int) $row->gross;
            $txByMonth[$ym]['discount'] += (int) $row->discount;
            $txByMonth[$ym]['revenue'] += (int) $row->revenue;
            $txByMonth[$ym]['commission'] += (int) $row->commission;
        }

        $expDaily = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->where('is_commission_payout', false)
            ->selectRaw('expense_date as dt, COALESCE(SUM(amount), 0) as expenses')
            ->groupBy('expense_date')
            ->get();

        $expByMonth = [];
        foreach ($expDaily as $row) {
            $ym = substr((string) ($row->dt ?? ''), 0, 7);
            if ($ym === '') {
                continue;
            }
            $expByMonth[$ym] = ($expByMonth[$ym] ?? 0) + (int) $row->expenses;
        }

        $rows = collect();
        $cursor = $start->copy()->startOfMonth();
        while ($cursor->lte($end)) {
            $ym = $cursor->format('Y-m');
            $tx = $txByMonth[$ym] ?? null;
            $revenue = (int) ($tx['revenue'] ?? 0);
            $commission = (int) ($tx['commission'] ?? 0);
            $expenses = (int) ($expByMonth[$ym] ?? 0);

            $rows->push([
                'month' => $ym,
                'transactions' => (int) ($tx['count'] ?? 0),
                'gross_revenue' => (int) ($tx['gross'] ?? 0),
                'discount' => (int) ($tx['discount'] ?? 0),
                'net_revenue' => $revenue,
                'expenses' => $expenses,
                'washer_commissions' => $commission,
                'net_profit' => $revenue - $expenses - $commission,
            ]);

            $cursor->addMonth();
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

    /**
     * Shared financial calculation for Dashboard and P&L Summary so both always
     * use the exact same profit definition:
     * net_profit = net_revenue - operational_expenses - washer_commissions.
     *
     * Note: Expenses flagged with `is_commission_payout = true` represent cash
     * disbursements of washer commissions already accrued on transactions, so
     * they are excluded from `total_expenses` to prevent double counting in P&L
     * and reported separately as `commission_payouts`.
     */
    private function calculatePeriodFinancials(Carbon $start, Carbon $end): array
    {
        $totals = Transaction::query()
            ->whereBetween('transaction_at', [$start, $end])
            ->where('payment_status', 'paid')
            ->selectRaw(
                'COUNT(*) as paid_count,
                COALESCE(SUM(subtotal), 0) as gross_revenue,
                COALESCE(SUM(discount_amount), 0) as total_discount,
                COALESCE(SUM(total_amount), 0) as net_revenue,
                COALESCE(SUM(washer_commission), 0) as total_commission'
            )
            ->first();

        $expenseTotals = Expense::query()
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN is_commission_payout = 0 THEN amount ELSE 0 END), 0) as operational_expenses,
                COALESCE(SUM(CASE WHEN is_commission_payout = 1 THEN amount ELSE 0 END), 0) as commission_payouts'
            )
            ->first();

        $totalExpenses = (int) ($expenseTotals->operational_expenses ?? 0);
        $commissionPayouts = (int) ($expenseTotals->commission_payouts ?? 0);

        $netRevenue = (int) ($totals->net_revenue ?? 0);
        $totalCommission = (int) ($totals->total_commission ?? 0);

        return [
            'paid_transactions' => (int) ($totals->paid_count ?? 0),
            'gross_revenue' => (int) ($totals->gross_revenue ?? 0),
            'total_discount' => (int) ($totals->total_discount ?? 0),
            'net_revenue' => $netRevenue,
            'total_expenses' => $totalExpenses,
            'washer_commissions' => $totalCommission,
            'commission_payouts' => $commissionPayouts,
            'net_profit' => $netRevenue - $totalExpenses - $totalCommission,
        ];
    }

    private function periodMetrics(Carbon $start, Carbon $end): array
    {
        $financials = $this->calculatePeriodFinancials($start, $end);

        return [
            'revenue' => $financials['net_revenue'],
            'expenses' => $financials['total_expenses'],
            'commissions' => $financials['washer_commissions'],
            'profit' => $financials['net_profit'],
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
        $dateFormat = app()->getLocale() === 'id' ? 'd/m/Y' : 'Y-m-d';
        $rows = $this->getDailyRows(30, $start, $end)->map(fn (array $row) => [
            Carbon::parse($row['date'])->format($dateFormat),
            $row['transactions'],
            Currency::idr($row['gross_revenue']),
            Currency::idr($row['discount']),
            Currency::idr($row['net_revenue']),
        ])->all();

        return [
            'title' => __('reports.report_types.daily_income'),
            'headers' => [
                __('reports.headers.date'),
                __('reports.headers.paid_transactions'),
                __('reports.headers.gross_revenue'),
                __('reports.headers.discount'),
                __('reports.headers.net_revenue'),
            ],
            'rows' => $rows,
        ];
    }

    private function monthlyIncomeDataset(Carbon $start, Carbon $end): array
    {
        $rows = $this->getMonthlyRows(12, $start, $end)->map(fn (array $row) => [
            $row['month'],
            $row['transactions'],
            Currency::idr($row['gross_revenue']),
            Currency::idr($row['discount']),
            Currency::idr($row['net_revenue']),
        ])->all();

        return [
            'title' => __('reports.report_types.monthly_income'),
            'headers' => [
                __('reports.headers.month'),
                __('reports.headers.paid_transactions'),
                __('reports.headers.gross_revenue'),
                __('reports.headers.discount'),
                __('reports.headers.net_revenue'),
            ],
            'rows' => $rows,
        ];
    }

    private function expensesDataset(Carbon $start, Carbon $end): array
    {
        $dateFormat = app()->getLocale() === 'id' ? 'd/m/Y' : 'Y-m-d';
        $rows = Expense::with(['expenseCategory', 'user'])
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('expense_date')
            ->get()
            ->map(fn (Expense $e) => [
                $e->expense_date?->format($dateFormat) ?? '-',
                $e->expenseCategory?->name ?? ucfirst($e->category),
                $e->description,
                strtoupper($e->payment_method),
                $e->paid_by ?? $e->user?->name ?? '-',
                Currency::idr($e->amount),
            ])
            ->all();

        return [
            'title' => __('reports.report_types.expenses'),
            'headers' => [
                __('reports.headers.date'),
                __('reports.headers.category'),
                __('reports.headers.description'),
                __('reports.headers.payment_method'),
                __('reports.headers.paid_by'),
                __('reports.headers.amount'),
            ],
            'rows' => $rows,
        ];
    }

    private function profitLossDataset(Carbon $start, Carbon $end, ?array $precomputedSummary = null): array
    {
        $summary = $precomputedSummary ?? $this->getSummary($start, $end);

        return [
            'title' => __('reports.report_types.profit_loss'),
            'headers' => [
                __('reports.headers.metric'),
                __('reports.headers.amount'),
            ],
            'rows' => [
                [__('reports.rows.gross_revenue'), Currency::idr($summary['gross_revenue'])],
                [__('reports.rows.total_discounts'), Currency::idr($summary['total_discount'])],
                [__('reports.rows.net_revenue'), Currency::idr($summary['net_revenue'])],
                [__('reports.rows.total_expenses'), Currency::idr($summary['total_expenses'])],
                [__('reports.rows.washer_commissions'), Currency::idr($summary['washer_commissions'])],
                ['Komisi Dibayar (Payout)', Currency::idr($summary['commission_payouts'])],
                ['Sisa Komisi Terutang', Currency::idr($summary['commission_outstanding'])],
                [__('reports.rows.net_profit'), Currency::idr($summary['net_profit'])],
                [__('reports.rows.receivables'), Currency::idr($summary['unpaid_completed_amount'])],
            ],
        ];
    }

    private function washerCommissionsDataset(Carbon $start, Carbon $end, ?int $washerId = null): array
    {
        $data = $this->getWasherCommissions($start, $end, $washerId);
        $rows = $data['rows']->map(function (array $row): array {
            $scheme = $row['commission_type'] === 'fixed'
                ? Currency::idr($row['commission_value'])
                : $row['commission_value'] . '%';

            return [
                $row['washer_name'],
                $scheme,
                $row['paid_transactions'],
                Currency::idr($row['paid_revenue']),
                Currency::idr($row['paid_commission']),
                $row['unpaid_transactions'],
                Currency::idr($row['unpaid_commission']),
            ];
        })->all();

        if ($rows !== []) {
            $totals = $data['totals'];
            $rows[] = [
                __('reports.rows.total'),
                '-',
                $totals['paid_transactions'],
                Currency::idr($totals['paid_revenue']),
                Currency::idr($totals['paid_commission']),
                $totals['unpaid_transactions'],
                Currency::idr($totals['unpaid_commission']),
            ];
        }

        return [
            'title' => __('reports.report_types.washer_commissions'),
            'headers' => [
                __('reports.headers.washer_name'),
                __('reports.headers.commission_rate'),
                __('reports.headers.paid_transactions'),
                __('reports.headers.paid_turnover'),
                __('reports.headers.paid_commission'),
                __('reports.headers.unpaid_transactions'),
                __('reports.headers.unpaid_commission'),
            ],
            'rows' => $rows,
        ];
    }

    private function inventoryMovementDataset(Carbon $start, Carbon $end): array
    {
        $dateTimeFormat = app()->getLocale() === 'id' ? 'd/m/Y H:i' : 'Y-m-d H:i';
        $displayTz = (string) config('app.display_timezone', 'Asia/Jakarta');

        $rows = StockMovement::with(['inventoryItem', 'user'])
            ->whereBetween('moved_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->orderBy('moved_at')
            ->get()
            ->map(fn (StockMovement $m) => [
                $m->moved_at?->timezone($displayTz)->format($dateTimeFormat) ?? '-',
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
            'title' => __('reports.report_types.inventory_movement'),
            'headers' => [
                __('reports.headers.date_wib'),
                __('reports.headers.sku'),
                __('reports.headers.item_name'),
                __('reports.headers.type'),
                __('reports.headers.qty_change'),
                __('reports.headers.before'),
                __('reports.headers.after'),
                __('reports.headers.notes'),
            ],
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
                (float) $item->current_stock < 0
                    ? 'Stok Minus'
                    : ($item->isLowStock() ? __('reports.rows.low_stock') : __('reports.rows.in_stock')),
                Currency::idr($item->unit_cost),
                Currency::idr((float) $item->current_stock * (int) $item->unit_cost),
            ])
            ->all();

        return [
            'title' => __('reports.report_types.stock_balance'),
            'headers' => [
                __('reports.headers.sku'),
                __('reports.headers.item_name'),
                __('reports.headers.unit'),
                __('reports.headers.current_stock'),
                __('reports.headers.min_stock'),
                __('reports.headers.status'),
                __('reports.headers.unit_cost'),
                __('reports.headers.stock_value'),
            ],
            'rows' => $rows,
        ];
    }
}
