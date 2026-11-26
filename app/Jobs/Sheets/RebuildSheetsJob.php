<?php

namespace App\Jobs\Sheets;

use App\Services\Sheets\SheetsSyncService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;

class RebuildSheetsJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120];

    public int $uniqueFor = 120;

    public function middleware(): array
    {
        return [(new WithoutOverlapping('sheets-full-rebuild'))->dontRelease()];
    }

    public function handle(SheetsSyncService $syncService): void
    {
        $syncService->rebuildAll(self::class);
    }
}
