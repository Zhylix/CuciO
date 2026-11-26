<?php

namespace App\Console\Commands;

use App\Services\Sheets\SheetsSyncService;
use Illuminate\Console\Command;

class SheetsCheckCommand extends Command
{
    protected $signature = 'sheets:check';

    protected $description = 'Check Google Sheets configuration, credentials, and tab connectivity';

    public function handle(SheetsSyncService $syncService): int
    {
        $result = $syncService->check();

        $this->info($result['message']);
        $this->line('Spreadsheet: ' . ($result['title'] ?? '-'));
        $this->line('Detected tabs: ' . implode(', ', $result['sheets']));

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
