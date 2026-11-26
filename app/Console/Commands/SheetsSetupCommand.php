<?php

namespace App\Console\Commands;

use App\Services\Sheets\SheetsSyncService;
use Illuminate\Console\Command;

class SheetsSetupCommand extends Command
{
    protected $signature = 'sheets:setup';

    protected $description = 'Create required Google Sheets tabs and write English headers';

    public function handle(SheetsSyncService $syncService): int
    {
        $syncService->setup();

        $this->info('Google Sheets tabs and English headers initialized.');

        return self::SUCCESS;
    }
}
