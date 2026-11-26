<?php

namespace App\Observers;

use App\Jobs\Sheets\SyncStockMovementsSheetJob;
use App\Models\StockMovement;
use App\Observers\Concerns\DispatchesSheetSync;

class StockMovementObserver
{
    use DispatchesSheetSync;

    public function saved(StockMovement $movement): void
    {
        $this->safeDispatch(
            SyncStockMovementsSheetJob::class,
            config('sheets.tabs.stock_movements', 'Stock Movements')
        );
    }

    public function deleted(StockMovement $movement): void
    {
        $this->safeDispatch(
            SyncStockMovementsSheetJob::class,
            config('sheets.tabs.stock_movements', 'Stock Movements')
        );
    }
}
