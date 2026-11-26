<?php

namespace App\Services\Sheets;

interface SheetsClientInterface
{
    public function isEnabled(): bool;

    /**
     * @return array{ok: bool, title: string|null, sheets: array<int, string>, message: string}
     */
    public function checkConnection(): array;

    /**
     * @param  array<int, string>  $tabNames
     */
    public function ensureTabsExist(array $tabNames): void;

    /**
     * @param  array<int, array<int, scalar|null>>  $rows
     */
    public function replaceTab(string $tabName, array $rows): void;

    /**
     * Append a single row and return its 1-based sheet row number if available.
     *
     * @param  array<int, scalar|null>  $row
     */
    public function appendRow(string $tabName, array $row): ?int;

    /**
     * Update a specific 1-based row in a tab.
     *
     * @param  array<int, scalar|null>  $row
     */
    public function updateRow(string $tabName, int $rowNumber, array $row): void;

    /**
     * Clear/delete a specific 1-based row in a tab.
     */
    public function deleteRow(string $tabName, int $rowNumber): void;
}
