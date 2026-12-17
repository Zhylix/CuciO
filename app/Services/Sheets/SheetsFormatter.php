<?php

namespace App\Services\Sheets;

use App\Models\Expense;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryUsage;
use App\Models\Transaction;
use Illuminate\Support\Collection;

class SheetsFormatter
{
    public function headersFor(string $tabKey): array
    {
        return match ($tabKey) {
            'income' => [
                'Waktu',
                'Tipe Mobil',
                'Tipe Pembayaran',
                'Harga (IDR)',
            ],
            'income_detail' => [
                'Invoice Number',
                'Transaction Date (Asia/Jakarta)',
                'Customer Name',
                'Plate Number',
                'Vehicle Type',
                'Services',
                'Washer',
                'Cashier',
                'Wash Status',
                'Payment Status',
                'Payment Method',
                'Subtotal (IDR)',
                'Discount (IDR)',
                'Total Amount (IDR)',
                'Washer Commission (IDR)',
            ],
            'expenses' => [
                'ID',
                'Expense Date',
                'Category',
                'Description',
                'Amount (IDR)',
                'Payment Method',
                'Paid By',
                'Notes',
            ],
            'expense_summary' => [
                'Category Code',
                'Category Name',
                'Item Count',
                'Subtotal (IDR)',
            ],
            'inventory_purchases' => [
                'ID',
                'Purchase Date',
                'SKU',
                'Item Name',
                'Quantity',
                'Unit',
                'Unit Cost (IDR)',
                'Total Cost (IDR)',
                'Supplier',
                'Recorded By',
                'Notes',
            ],
            'inventory_usage' => [
                'ID',
                'Usage Date',
                'SKU',
                'Item Name',
                'Quantity',
                'Unit',
                'Recorded By',
                'Notes',
            ],
            'stock_balance' => [
                'SKU',
                'Item Name',
                'Unit',
                'Current Stock',
                'Minimum Stock',
                'Status',
                'Unit Cost (IDR)',
                'Stock Value (IDR)',
                'Supplier',
            ],
            'monthly_summary' => [
                'Month',
                'Paid Transactions',
                'Gross Revenue (IDR)',
                'Discount (IDR)',
                'Net Revenue (IDR)',
                'Expenses (IDR)',
                'Washer Commissions (IDR)',
                'Net Profit (IDR)',
            ],
            'sales_daily' => ['Tanggal', 'Jumlah Transaksi', 'Total Harga (IDR)', 'Selisih vs Hari Sebelumnya (IDR)', 'Perubahan (%)', 'Status'],
            'sales_weekly' => ['Minggu', 'Jumlah Transaksi', 'Total Harga (IDR)', 'Selisih vs Minggu Sebelumnya (IDR)', 'Perubahan (%)', 'Status'],
            'sales_monthly' => ['Bulan', 'Jumlah Transaksi', 'Total Harga (IDR)', 'Selisih vs Bulan Sebelumnya (IDR)', 'Perubahan (%)', 'Status'],
            'sales_comparison' => ['Perbandingan', 'Periode Sekarang', 'Total Sekarang (IDR)', 'Periode Sebelumnya', 'Total Sebelumnya (IDR)', 'Selisih (IDR)', 'Perubahan (%)', 'Status'],
            default => [],
        };
    }

    public function formatIncome(Transaction $tx): array
    {
        return $this->sanitizeRow([
            $tx->transaction_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
            $tx->vehicleType?->name ?? '-',
            strtoupper((string) $tx->payment_method),
            (int) $tx->total_amount,
        ]);
    }

    public function formatIncomeDetail(Transaction $tx): array
    {
        $services = $tx->items
            ->map(fn ($item) => "{$item->service_name} x{$item->quantity}")
            ->implode(', ');

        return $this->sanitizeRow([
            $tx->invoice_number,
            $tx->transaction_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
            $tx->customer?->name ?? $tx->customer_name ?? 'Walk-in Customer',
            $tx->plate_number,
            $tx->vehicleType?->name ?? '-',
            $services,
            $tx->washer?->name ?? '-',
            $tx->cashier?->name ?? '-',
            ucfirst($tx->wash_status),
            ucfirst($tx->payment_status),
            strtoupper((string) $tx->payment_method),
            (int) $tx->subtotal,
            (int) $tx->discount_amount,
            (int) $tx->total_amount,
            (int) $tx->washer_commission,
        ]);
    }

    public function formatExpense(Expense $expense): array
    {
        $categories = [
            'utilities' => 'Utilities',
            'supplies' => 'Supplies',
            'inventory_purchase' => 'Inventory Purchase',
            'salary_commission' => 'Salary & Commission',
            'maintenance' => 'Maintenance',
            'rent' => 'Rent',
            'other' => 'Other',
        ];

        return $this->sanitizeRow([
            $expense->id,
            $expense->expense_date?->format('Y-m-d'),
            $expense->expenseCategory?->name ?? ($categories[$expense->category] ?? ucfirst($expense->category)),
            $expense->description,
            (int) $expense->amount,
            strtoupper($expense->payment_method),
            $expense->paid_by ?? $expense->user?->name ?? '-',
            $expense->notes ?? '',
        ]);
    }

    public function formatInventoryPurchase(InventoryPurchase $purchase): array
    {
        return $this->sanitizeRow([
            $purchase->id,
            $purchase->purchase_date?->format('Y-m-d'),
            $purchase->inventoryItem?->sku ?? '-',
            $purchase->inventoryItem?->name ?? '-',
            (float) $purchase->quantity,
            $purchase->inventoryItem?->unit ?? '-',
            (int) $purchase->unit_cost,
            (int) $purchase->total_cost,
            $purchase->supplier?->name ?? '-',
            $purchase->user?->name ?? '-',
            $purchase->notes ?? '',
        ]);
    }

    public function formatInventoryUsage(InventoryUsage $usage): array
    {
        return $this->sanitizeRow([
            $usage->id,
            $usage->usage_date?->format('Y-m-d'),
            $usage->inventoryItem?->sku ?? '-',
            $usage->inventoryItem?->name ?? '-',
            (float) $usage->quantity,
            $usage->inventoryItem?->unit ?? '-',
            $usage->user?->name ?? '-',
            $usage->notes ?? '',
        ]);
    }

    public function formatStockBalance(InventoryItem $item): array
    {
        $status = $item->isLowStock() ? 'Low Stock' : 'In Stock';
        $stockValue = (int) round((float) $item->current_stock * (int) $item->unit_cost);

        return $this->sanitizeRow([
            $item->sku,
            $item->name,
            $item->unit,
            (float) $item->current_stock,
            (float) $item->min_stock,
            $status,
            (int) $item->unit_cost,
            $stockValue,
            $item->supplier?->name ?? '-',
        ]);
    }

    private function sanitizeRow(array $row): array
    {
        return array_map(function (mixed $value): mixed {
            if (! is_string($value) || $value === '' || $value === '-') {
                return $value;
            }

            if (preg_match('/^[=+\-@\t\r]/', $value) === 1 && ! is_numeric($value)) {
                return "'" . $value;
            }

            return $value;
        }, $row);
    }

    public function formatMonthlyRows(Collection $rows): array
    {
        return $rows->map(fn (array $row) => [
            $row['month'],
            $row['transactions'],
            $row['gross_revenue'],
            $row['discount'],
            $row['net_revenue'],
            $row['expenses'],
            $row['washer_commissions'],
            $row['net_profit'],
        ])->values()->all();
    }

    public function formatExpenseCategorySummaryRows(Collection $rows): array
    {
        $formatted = $rows->map(fn (array $row) => $this->sanitizeRow([
            $row['code'],
            $row['name'],
            (int) $row['count'],
            (int) $row['subtotal'],
        ]))->values()->all();

        if ($formatted !== []) {
            $formatted[] = [
                '',
                'TOTAL',
                (int) $rows->sum('count'),
                (int) $rows->sum('subtotal'),
            ];
        }

        return $formatted;
    }

    public static function trendLabel(string $trend): string
    {
        return match ($trend) {
            'up' => 'Naik',
            'down' => 'Turun',
            default => 'Tetap',
        };
    }

    /**
     * Rows per period (day/week/month) with a trailing TOTAL row.
     */
    public function formatSalesRows(Collection $rows): array
    {
        $formatted = $rows->map(fn (array $row) => [
            $row['label'],
            $row['transactions'],
            $row['total'],
            $row['difference'],
            $row['percent'] === null ? '-' : $row['percent'],
            self::trendLabel($row['trend']),
        ])->values()->all();

        if ($formatted !== []) {
            $formatted[] = ['TOTAL', (int) $rows->sum('transactions'), (int) $rows->sum('total'), '', '', ''];
        }

        return $formatted;
    }

    public function formatSalesComparisonRows(array $comparisons): array
    {
        $names = ['day' => 'Hari ini vs kemarin', 'week' => 'Minggu ini vs minggu lalu', 'month' => 'Bulan ini vs bulan lalu'];
        $rows = [];

        foreach ($names as $key => $name) {
            $c = $comparisons[$key];
            $rows[] = [
                $name,
                $c['current_label'],
                $c['current'],
                $c['previous_label'],
                $c['previous'],
                $c['difference'],
                $c['percent'] === null ? '-' : $c['percent'],
                self::trendLabel($c['trend']),
            ];
        }

        return $rows;
    }
}
