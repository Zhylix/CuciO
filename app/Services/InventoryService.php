<?php

namespace App\Services;

use App\Models\InventoryAdjustment;
use App\Models\InventoryItem;
use App\Models\InventoryPurchase;
use App\Models\InventoryUsage;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(
        private readonly ExpenseService $expenseService
    ) {}

    public function recordPurchase(array $data, User $actor): InventoryPurchase
    {
        return DB::transaction(function () use ($data, $actor): InventoryPurchase {
            $item = InventoryItem::findOrFail($data['inventory_item_id']);
            $qty = abs((float) $data['quantity']);
            $unitCost = (int) ($data['unit_cost'] ?? 0);
            if ($unitCost <= 0) {
                throw ValidationException::withMessages([
                    'unit_cost' => 'Harga beli satuan harus lebih dari Rp 0.',
                ]);
            }
            $totalCost = (int) round($qty * $unitCost);

            $purchase = InventoryPurchase::create([
                'purchase_date' => $data['purchase_date'],
                'inventory_item_id' => $item->id,
                'quantity' => $qty,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'supplier_id' => $data['supplier_id'] ?? $item->supplier_id,
                'notes' => $data['notes'] ?? null,
                'user_id' => $actor->id,
            ]);

            $movement = $this->applyStockChange(
                item: $item,
                type: 'purchase',
                quantityChange: $qty,
                actor: $actor,
                unitCost: $unitCost,
                referenceType: InventoryPurchase::class,
                referenceId: $purchase->id,
                notes: $data['notes'] ?? "Purchase #{$purchase->id}",
                movedAt: $data['purchase_date'],
                rejectIfInsufficient: false
            );

            $this->expenseService->recordInventoryPurchase($movement, $totalCost, $actor);

            return $purchase->load(['inventoryItem', 'supplier', 'user']);
        });
    }

    public function recordUsage(array $data, User $actor): InventoryUsage
    {
        return DB::transaction(function () use ($data, $actor): InventoryUsage {
            $item = InventoryItem::findOrFail($data['inventory_item_id']);
            $qty = abs((float) $data['quantity']);

            $usage = InventoryUsage::create([
                'usage_date' => $data['usage_date'],
                'inventory_item_id' => $item->id,
                'quantity' => $qty,
                'notes' => $data['notes'] ?? null,
                'user_id' => $actor->id,
            ]);

            $this->applyStockChange(
                item: $item,
                type: 'usage',
                quantityChange: -$qty,
                actor: $actor,
                unitCost: null,
                referenceType: InventoryUsage::class,
                referenceId: $usage->id,
                notes: $data['notes'] ?? "Usage #{$usage->id}",
                movedAt: $data['usage_date'],
                rejectIfInsufficient: true
            );

            return $usage->load(['inventoryItem', 'user']);
        });
    }

    public function recordAdjustment(array $data, User $actor): InventoryAdjustment
    {
        return DB::transaction(function () use ($data, $actor): InventoryAdjustment {
            $item = InventoryItem::findOrFail($data['inventory_item_id']);
            $change = (float) $data['quantity_change'];

            $adjustment = InventoryAdjustment::create([
                'adjustment_date' => $data['adjustment_date'],
                'inventory_item_id' => $item->id,
                'quantity_change' => $change,
                'reason' => $data['reason'],
                'user_id' => $actor->id,
            ]);

            $this->applyStockChange(
                item: $item,
                type: 'adjustment',
                quantityChange: $change,
                actor: $actor,
                unitCost: null,
                referenceType: InventoryAdjustment::class,
                referenceId: $adjustment->id,
                notes: $data['reason'],
                movedAt: $data['adjustment_date'],
                rejectIfInsufficient: true
            );

            return $adjustment->load(['inventoryItem', 'user']);
        });
    }

    public function recordMovement(
        InventoryItem $item,
        string $type,
        float $quantity,
        ?User $actor = null,
        ?int $unitCost = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        bool $rejectIfInsufficient = true
    ): StockMovement {
        if ($type === 'purchase' && $actor !== null) {
            $purchase = $this->recordPurchase([
                'purchase_date' => now()->toDateString(),
                'inventory_item_id' => $item->id,
                'quantity' => abs($quantity),
                'unit_cost' => $unitCost ?? 0,
                'supplier_id' => $item->supplier_id,
                'notes' => $notes,
            ], $actor);

            return StockMovement::query()
                ->where('reference_type', InventoryPurchase::class)
                ->where('reference_id', $purchase->id)
                ->latest('id')
                ->firstOrFail();
        }

        return DB::transaction(function () use ($item, $type, $quantity, $actor, $unitCost, $referenceType, $referenceId, $notes, $rejectIfInsufficient): StockMovement {
            $quantityChange = match ($type) {
                'usage' => -abs($quantity),
                default => $quantity,
            };

            return $this->applyStockChange(
                item: $item,
                type: $type,
                quantityChange: $quantityChange,
                actor: $actor,
                unitCost: $unitCost,
                referenceType: $referenceType,
                referenceId: $referenceId,
                notes: $notes,
                movedAt: null,
                rejectIfInsufficient: $rejectIfInsufficient
            );
        });
    }

    public function restoreForVoidedTransaction(Transaction $transaction, ?User $actor = null, string $reason = ''): void
    {
        $movements = StockMovement::query()
            ->where('reference_type', Transaction::class)
            ->where('reference_id', $transaction->id)
            ->with(['inventoryItem' => fn ($query) => $query->withTrashed()])
            ->get();

        $netByItem = [];
        $itemsById = [];

        foreach ($movements as $movement) {
            if (! $movement->inventoryItem) {
                continue;
            }

            $itemId = $movement->inventory_item_id;
            $itemsById[$itemId] = $movement->inventoryItem;
            $netByItem[$itemId] = round(($netByItem[$itemId] ?? 0.0) + (float) $movement->quantity_change, 2);
        }

        foreach ($netByItem as $itemId => $netChange) {
            if ($netChange >= 0) {
                continue;
            }

            $this->applyStockChange(
                item: $itemsById[$itemId],
                type: 'void_return',
                quantityChange: abs($netChange),
                actor: $actor,
                unitCost: null,
                referenceType: Transaction::class,
                referenceId: $transaction->id,
                notes: "Void return {$transaction->invoice_number}".($reason !== '' ? ": {$reason}" : ''),
                movedAt: null,
                rejectIfInsufficient: false
            );
        }
    }

    public function reconcileForTransaction(Transaction $transaction, ?User $actor = null, string $reason = ''): void
    {
        DB::transaction(function () use ($transaction, $actor, $reason): void {
            $lockedTx = Transaction::with('items.service.recipes.inventoryItem')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            $expectedNetByItem = [];
            $itemsById = [];

            foreach ($lockedTx->items as $item) {
                $service = $item->service;
                if (! $service) {
                    continue;
                }

                foreach ($service->recipes as $recipe) {
                    $totalUsed = round((float) $recipe->quantity_used * (int) $item->quantity, 2);
                    if ($totalUsed <= 0 || ! $recipe->inventoryItem) {
                        continue;
                    }

                    $itemId = $recipe->inventoryItem->id;
                    $itemsById[$itemId] = $recipe->inventoryItem;
                    $expectedNetByItem[$itemId] = round(($expectedNetByItem[$itemId] ?? 0.0) - $totalUsed, 2);
                }
            }

            $existingMovements = StockMovement::query()
                ->where('reference_type', Transaction::class)
                ->where('reference_id', $lockedTx->id)
                ->with(['inventoryItem' => fn ($query) => $query->withTrashed()])
                ->get();

            $currentNetByItem = [];
            foreach ($existingMovements as $movement) {
                if (! $movement->inventoryItem) {
                    continue;
                }

                $itemId = $movement->inventory_item_id;
                $itemsById[$itemId] = $itemsById[$itemId] ?? $movement->inventoryItem;
                $currentNetByItem[$itemId] = round(($currentNetByItem[$itemId] ?? 0.0) + (float) $movement->quantity_change, 2);
            }

            $allItemIds = array_unique(array_merge(array_keys($expectedNetByItem), array_keys($currentNetByItem)));

            foreach ($allItemIds as $itemId) {
                $expectedNet = $expectedNetByItem[$itemId] ?? 0.0;
                $currentNet = $currentNetByItem[$itemId] ?? 0.0;
                $delta = round($expectedNet - $currentNet, 2);

                if (abs($delta) < 0.005 || ! isset($itemsById[$itemId])) {
                    continue;
                }

                $this->applyStockChange(
                    item: $itemsById[$itemId],
                    type: 'adjustment',
                    quantityChange: $delta,
                    actor: $actor,
                    unitCost: null,
                    referenceType: Transaction::class,
                    referenceId: $lockedTx->id,
                    notes: "Edit transaksi {$lockedTx->invoice_number}".($reason !== '' ? ": {$reason}" : ''),
                    movedAt: null,
                    rejectIfInsufficient: false
                );
            }

            $lockedTx->forceFill(['stock_deducted' => true])->saveQuietly();
        });
    }

    public function deductForTransaction(Transaction $transaction, ?User $actor = null): void
    {
        if ($transaction->stock_deducted) {
            return;
        }

        DB::transaction(function () use ($transaction, $actor): void {
            $lockedTx = Transaction::with('items.service.recipes.inventoryItem')
                ->lockForUpdate()
                ->findOrFail($transaction->id);

            if ($lockedTx->stock_deducted) {
                return;
            }

            foreach ($lockedTx->items as $item) {
                $service = $item->service;
                if (! $service) {
                    continue;
                }

                if ($service->recipes->isEmpty()) {
                    Log::warning('Service has no inventory recipe; skipping stock deduction', [
                        'transaction_id' => $lockedTx->id,
                        'invoice_number' => $lockedTx->invoice_number,
                        'service_id' => $service->id,
                        'service_name' => $service->name,
                    ]);

                    continue;
                }

                foreach ($service->recipes as $recipe) {
                    $totalUsed = (float) $recipe->quantity_used * (int) $item->quantity;
                    if ($totalUsed <= 0 || ! $recipe->inventoryItem) {
                        continue;
                    }

                    $this->applyStockChange(
                        item: $recipe->inventoryItem,
                        type: 'usage',
                        quantityChange: -$totalUsed,
                        actor: $actor,
                        unitCost: null,
                        referenceType: Transaction::class,
                        referenceId: $lockedTx->id,
                        notes: "Auto usage for {$lockedTx->invoice_number} ({$item->service_name})",
                        movedAt: null,
                        rejectIfInsufficient: false
                    );
                }
            }

            $lockedTx->forceFill(['stock_deducted' => true])->saveQuietly();
        });
    }

    private function applyStockChange(
        InventoryItem $item,
        string $type,
        float $quantityChange,
        ?User $actor,
        ?int $unitCost,
        ?string $referenceType,
        ?int $referenceId,
        ?string $notes,
        ?string $movedAt,
        bool $rejectIfInsufficient
    ): StockMovement {
        $lockedItem = InventoryItem::lockForUpdate()->findOrFail($item->id);
        $stockBefore = (float) $lockedItem->current_stock;
        $rawAfter = $stockBefore + $quantityChange;

        if ($rejectIfInsufficient && $rawAfter < 0) {
            throw ValidationException::withMessages([
                'quantity' => __('inventory.insufficient_stock', [
                    'item' => $lockedItem->name,
                    'available' => $stockBefore.' '.$lockedItem->unit,
                ]),
            ]);
        }

        $stockAfter = $rawAfter;

        $newUnitCost = (int) $lockedItem->unit_cost;
        if ($type === 'purchase' && $unitCost !== null) {
            $purchaseQty = abs($quantityChange);
            if ($stockBefore <= 0 || ($stockBefore + $purchaseQty) <= 0) {
                $newUnitCost = $unitCost;
            } else {
                $newUnitCost = (int) round(
                    (($stockBefore * (int) $lockedItem->unit_cost) + ($purchaseQty * $unitCost))
                    / ($stockBefore + $purchaseQty)
                );
            }
        }

        $lockedItem->update([
            'current_stock' => $stockAfter,
            'unit_cost' => $newUnitCost,
        ]);

        return StockMovement::create([
            'inventory_item_id' => $lockedItem->id,
            'type' => $type,
            'quantity_change' => $quantityChange,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'unit_cost' => $unitCost ?? $lockedItem->unit_cost,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'notes' => $notes,
            'user_id' => $actor?->id,
            'moved_at' => $movedAt ? now()->parse($movedAt)->setTimeFrom(now()) : now(),
        ]);
    }
}
