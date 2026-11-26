<?php

namespace App\Console\Commands;

use App\Jobs\Sheets\RebuildSheetsJob;
use App\Services\Sheets\SheetsSyncService;
use Illuminate\Console\Command;

class SheetsRebuildCommand extends Command
{
    protected $signature = 'sheets:rebuild {--sync : Run synchronously instead of dispatching to the queue}';

    protected $description = 'Rebuild all Google Sheets tabs from MySQL primary data';

    public function handle(SheetsSyncService $syncService): int
    {
        if ($this->option('sync')) {
            $syncService->rebuildAll('sheets:rebuild --sync');
            $this->info('All Google Sheets tabs rebuilt synchronously.');

            return self::SUCCESS;
        }

        RebuildSheetsJob::dispatch()->onQueue((string) config('sheets.queue', 'sheets'));
        $this->info('Full Google Sheets rebuild job dispatched to queue [' . config('sheets.queue', 'sheets') . '].');

        return self::SUCCESS;
    }
}
