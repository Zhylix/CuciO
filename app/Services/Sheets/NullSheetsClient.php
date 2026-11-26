<?php

namespace App\Services\Sheets;

use Illuminate\Support\Facades\Log;

class NullSheetsClient implements SheetsClientInterface
{
    private int $nextRow = 2;

    public function isEnabled(): bool
    {
        return false;
    }

    public function checkConnection(): array
    {
        return [
            'ok' => true,
            'title' => 'Null Driver (Sync Disabled)',
            'sheets' => array_values(config('sheets.tabs', [])),
            'message' => 'Google Sheets sync is disabled (SHEETS_SYNC_ENABLED=false). Using NullSheetsClient.',
        ];
    }

    public function ensureTabsExist(array $tabNames): void
    {
        Log::debug('NullSheetsClient::ensureTabsExist', ['tabs' => $tabNames]);
    }

    public function replaceTab(string $tabName, array $rows): void
    {
        Log::debug('NullSheetsClient::replaceTab', [
            'tab' => $tabName,
            'row_count' => count($rows),
        ]);
    }

    public function appendRow(string $tabName, array $row): ?int
    {
        Log::debug('NullSheetsClient::appendRow', ['tab' => $tabName, 'row' => $row]);

        return $this->nextRow++;
    }

    public function updateRow(string $tabName, int $rowNumber, array $row): void
    {
        Log::debug('NullSheetsClient::updateRow', ['tab' => $tabName, 'row_number' => $rowNumber]);
    }

    public function deleteRow(string $tabName, int $rowNumber): void
    {
        Log::debug('NullSheetsClient::deleteRow', ['tab' => $tabName, 'row_number' => $rowNumber]);
    }
}
