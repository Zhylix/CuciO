<?php

namespace App\Observers;

use App\Jobs\Sheets\SyncModelToSheetJob;
use App\Models\InventoryItem;
use App\Observers\Concerns\DispatchesSheetSync;

class InventoryItemObserver
{
    use DispatchesSheetSync;

    public function saved(InventoryItem $item): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $item,
            'upsert',
            config('sheets.tabs.stock_balance', 'Stock Balance')
        );
    }

    public function deleted(InventoryItem $item): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $item,
            'delete',
            config('sheets.tabs.stock_balance', 'Stock Balance')
        );
    }
}
