<?php

namespace App\Observers;

use App\Jobs\Sheets\SyncModelToSheetJob;
use App\Models\InventoryUsage;
use App\Observers\Concerns\DispatchesSheetSync;

class InventoryUsageObserver
{
    use DispatchesSheetSync;

    public function saved(InventoryUsage $usage): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $usage,
            'upsert',
            config('sheets.tabs.inventory_usage', 'Inventory Usage')
        );
    }

    public function deleted(InventoryUsage $usage): void
    {
        $this->safeDispatchModel(
            SyncModelToSheetJob::class,
            $usage,
            'delete',
            config('sheets.tabs.inventory_usage', 'Inventory Usage')
        );
    }
}
