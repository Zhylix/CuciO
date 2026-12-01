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
            default => [],
        };
    }

    public function formatIncome(Transaction $tx): array
    {
        $services = $tx->items
            ->map(fn ($item) => "{$item->service_name} x{$item->quantity}")
            ->implode(', ');

        return [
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
            strtoupper($tx->payment_method),
            (int) $tx->subtotal,
            (int) $tx->discount_amount,
            (int) $tx->total_amount,
            (int) $tx->washer_commission,
        ];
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

        return [
            $expense->id,
            $expense->expense_date?->format('Y-m-d'),
            $expense->expenseCategory?->name ?? ($categories[$expense->category] ?? ucfirst($expense->category)),
            $expense->description,
            (int) $expense->amount,
            strtoupper($expense->payment_method),
            $expense->paid_by ?? $expense->user?->name ?? '-',
            $expense->notes ?? '',
        ];
    }

    public function formatInventoryPurchase(InventoryPurchase $purchase): array
    {
        return [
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
        ];
    }

    public function formatInventoryUsage(InventoryUsage $usage): array
    {
        return [
            $usage->id,
            $usage->usage_date?->format('Y-m-d'),
            $usage->inventoryItem?->sku ?? '-',
            $usage->inventoryItem?->name ?? '-',
            (float) $usage->quantity,
            $usage->inventoryItem?->unit ?? '-',
            $usage->user?->name ?? '-',
            $usage->notes ?? '',
        ];
    }

    public function formatStockBalance(InventoryItem $item): array
    {
        $status = $item->isLowStock() ? 'Low Stock' : 'In Stock';
        $stockValue = (int) round((float) $item->current_stock * (int) $item->unit_cost);

        return [
            $item->sku,
            $item->name,
            $item->unit,
            (float) $item->current_stock,
            (float) $item->min_stock,
            $status,
            (int) $item->unit_cost,
            $stockValue,
            $item->supplier?->name ?? '-',
        ];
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
        $formatted = $rows->map(fn (array $row) => [
            $row['code'],
            $row['name'],
            (int) $row['count'],
            (int) $row['subtotal'],
        ])->values()->all();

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
}
