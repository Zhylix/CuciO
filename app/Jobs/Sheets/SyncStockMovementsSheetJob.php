<?php

namespace App\Jobs\Sheets;

use App\Services\Sheets\SheetsSyncService;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SyncStockMovementsSheetJob implements ShouldBeUnique, ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120];

    public int $uniqueFor = 10;

    public function handle(SheetsSyncService $syncService): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $syncService->syncInventoryPurchases(self::class);
        $syncService->syncInventoryUsage(self::class);
        $syncService->syncStockBalance(self::class);
    }
}
