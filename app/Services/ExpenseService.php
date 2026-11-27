<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ExpenseService
{
    public function create(array $data, User $actor, ?UploadedFile $receipt = null): Expense
    {
        $category = ExpenseCategory::findOrFail($data['expense_category_id']);
        $receiptPath = $receipt ? $receipt->store('expense-receipts', 'local') : null;

        return Expense::create([
            'expense_date' => $data['expense_date'],
            'expense_category_id' => $category->id,
            'category' => strtolower($category->code),
            'description' => $data['description'],
            'amount' => (int) $data['amount'],
            'payment_method' => $data['payment_method'],
            'is_commission_payout' => (bool) ($data['is_commission_payout'] ?? false),
            'paid_by' => $data['paid_by'] ?? $actor->name,
            'receipt_path' => $receiptPath,
            'user_id' => $actor->id,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function update(Expense $expense, array $data, ?UploadedFile $receipt = null): Expense
    {
        $category = ExpenseCategory::findOrFail($data['expense_category_id']);
        $receiptPath = $expense->receipt_path;

        if ($receipt) {
            if ($receiptPath && Storage::disk('local')->exists($receiptPath)) {
                Storage::disk('local')->delete($receiptPath);
            }
            $receiptPath = $receipt->store('expense-receipts', 'local');
        }

        $expense->update([
            'expense_date' => $data['expense_date'],
            'expense_category_id' => $category->id,
            'category' => strtolower($category->code),
            'description' => $data['description'],
            'amount' => (int) $data['amount'],
            'payment_method' => $data['payment_method'],
            'is_commission_payout' => (bool) ($data['is_commission_payout'] ?? false),
            'paid_by' => $data['paid_by'] ?? $expense->paid_by,
            'receipt_path' => $receiptPath,
            'notes' => $data['notes'] ?? null,
        ]);

        return $expense->refresh();
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
    }

    /**
     * Hook for inventory purchase movements to automatically create an Expense
     * under the "Inventory Purchase" category.
     */
    public function recordInventoryPurchase(StockMovement $movement, int $totalAmount, ?User $actor = null): ?Expense
    {
        if ($totalAmount <= 0) {
            return null;
        }

        $category = ExpenseCategory::firstOrCreate(
            ['code' => 'INVENTORY_PURCHASE'],
            [
                'name' => 'Inventory Purchase',
                'description' => 'Automatic expense for inventory stock purchases',
                'is_active' => true,
            ]
        );

        $itemName = $movement->inventoryItem?->name ?? 'Inventory Item';

        return Expense::create([
            'expense_date' => ($movement->moved_at ?? now())->toDateString(),
            'expense_category_id' => $category->id,
            'category' => 'inventory_purchase',
            'description' => "Inventory Purchase: {$itemName} (+{$movement->quantity_change})",
            'amount' => $totalAmount,
            'payment_method' => 'cash',
            'paid_by' => $actor?->name ?? 'System',
            'reference_type' => StockMovement::class,
            'reference_id' => $movement->id,
            'user_id' => $actor?->id,
            'notes' => $movement->notes,
        ]);
    }
}
