<?php

namespace App\Observers;

use App\Jobs\Sheets\SyncModelToSheetJob;
use App\Models\InventoryPurchase;
use App\Observers\Concerns\DispatchesSheetSync;

class InventoryPurchaseObserver
{
    use DispatchesSheetSync;

    public function saved(InventoryPurchase $purchase): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $purchase,
            'upsert',
            config('sheets.tabs.inventory_purchases', 'Inventory Purchases')
        );
    }

    public function deleted(InventoryPurchase $purchase): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $purchase,
            'delete',
            config('sheets.tabs.inventory_purchases', 'Inventory Purchases')
        );
    }
}
