<?php

namespace App\Services\Sheets;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleSheetsClient implements SheetsClientInterface
{
    private const BASE_URL = 'https://sheets.googleapis.com/v4/spreadsheets';
    private const SCOPE = 'https://www.googleapis.com/auth/spreadsheets';

    public function isEnabled(): bool
    {
        return (bool) config('services.google_sheets.enabled', config('sheets.enabled', false));
    }

    public function checkConnection(): array
    {
        $spreadsheetId = $this->spreadsheetId();
        $token = $this->accessToken();

        $response = Http::withToken($token)
            ->timeout(20)
            ->get(self::BASE_URL . "/{$spreadsheetId}", [
                'fields' => 'properties.title,sheets.properties.title',
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Google Sheets API error: ' . $response->body());
        }

        $data = $response->json();
        $sheets = collect($data['sheets'] ?? [])
            ->pluck('properties.title')
            ->filter()
            ->values()
            ->all();

        return [
            'ok' => true,
            'title' => $data['properties']['title'] ?? null,
            'sheets' => $sheets,
            'message' => 'Connected to Google Sheets successfully.',
        ];
    }

    public function ensureTabsExist(array $tabNames): void
    {
        $status = $this->checkConnection();
        $missing = array_values(array_diff($tabNames, $status['sheets']));

        if ($missing === []) {
            return;
        }

        $requests = array_map(fn (string $title) => [
            'addSheet' => [
                'properties' => ['title' => $title],
            ],
        ], $missing);

        $response = Http::withToken($this->accessToken())
            ->timeout(20)
            ->post(self::BASE_URL . "/{$this->spreadsheetId()}:batchUpdate", [
                'requests' => $requests,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Failed to create Google Sheet tabs: ' . $response->body());
        }
    }

    public function replaceTab(string $tabName, array $rows): void
    {
        $spreadsheetId = $this->spreadsheetId();
        $token = $this->accessToken();
        $encodedTab = rawurlencode($tabName);

        $clearResponse = Http::withToken($token)
            ->timeout(20)
            ->withBody('{}', 'application/json')
            ->post(self::BASE_URL . "/{$spreadsheetId}/values/{$encodedTab}!A:Z:clear");

        if ($clearResponse->failed()) {
            throw new RuntimeException("Failed to clear tab [{$tabName}]: " . $clearResponse->body());
        }

        if ($rows === []) {
            return;
        }

        $updateResponse = Http::withToken($token)
            ->timeout(30)
            ->put(self::BASE_URL . "/{$spreadsheetId}/values/{$encodedTab}!A1?valueInputOption=USER_ENTERED", [
                'range' => "{$tabName}!A1",
                'majorDimension' => 'ROWS',
                'values' => $rows,
            ]);

        if ($updateResponse->failed()) {
            throw new RuntimeException("Failed to write tab [{$tabName}]: " . $updateResponse->body());
        }
    }

    public function appendRow(string $tabName, array $row): ?int
    {
        $spreadsheetId = $this->spreadsheetId();
        $encodedTab = rawurlencode($tabName);

        $response = Http::withToken($this->accessToken())
            ->timeout(20)
            ->post(self::BASE_URL . "/{$spreadsheetId}/values/{$encodedTab}!A1:append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS", [
                'range' => "{$tabName}!A1",
                'majorDimension' => 'ROWS',
                'values' => [$row],
            ]);

        if ($response->failed()) {
            throw new RuntimeException("Failed to append row to [{$tabName}]: " . $response->body());
        }

        $updatedRange = (string) ($response->json('updates.updatedRange') ?? '');
        if (preg_match('/!A(\d+):/', $updatedRange, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    public function updateRow(string $tabName, int $rowNumber, array $row): void
    {
        $spreadsheetId = $this->spreadsheetId();
        $encodedRange = rawurlencode("{$tabName}!A{$rowNumber}");

        $response = Http::withToken($this->accessToken())
            ->timeout(20)
            ->put(self::BASE_URL . "/{$spreadsheetId}/values/{$encodedRange}?valueInputOption=USER_ENTERED", [
                'range' => "{$tabName}!A{$rowNumber}",
                'majorDimension' => 'ROWS',
                'values' => [$row],
            ]);

        if ($response->failed()) {
            throw new RuntimeException("Failed to update row {$rowNumber} in [{$tabName}]: " . $response->body());
        }
    }

    public function deleteRow(string $tabName, int $rowNumber): void
    {
        $spreadsheetId = $this->spreadsheetId();
        $encodedRange = rawurlencode("{$tabName}!A{$rowNumber}:Z{$rowNumber}");

        $response = Http::withToken($this->accessToken())
            ->timeout(20)
            ->withBody('{}', 'application/json')
            ->post(self::BASE_URL . "/{$spreadsheetId}/values/{$encodedRange}:clear");

        if ($response->failed()) {
            throw new RuntimeException("Failed to clear row {$rowNumber} in [{$tabName}]: " . $response->body());
        }
    }

    private function spreadsheetId(): string
    {
        $id = (string) (config('services.google_sheets.spreadsheet_id') ?: config('sheets.spreadsheet_id'));
        if ($id === '') {
            throw new RuntimeException('GOOGLE_SHEETS_SPREADSHEET_ID is not configured.');
        }

        return $id;
    }

    private function accessToken(): string
    {
        $path = (string) (config('services.google_sheets.service_account_json_path') ?: config('sheets.service_account_json_path'));
        if ($path === '' || ! is_file($path)) {
            throw new RuntimeException("Google Service Account JSON not found at: {$path}");
        }

        $credentials = new ServiceAccountCredentials([self::SCOPE], $path);
        $tokenData = $credentials->fetchAuthToken();

        if (empty($tokenData['access_token'])) {
            throw new RuntimeException('Unable to fetch Google OAuth access token.');
        }

        return $tokenData['access_token'];
    }
}
