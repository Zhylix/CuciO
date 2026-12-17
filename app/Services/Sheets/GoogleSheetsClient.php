<?php

namespace App\Services\Sheets;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleSheetsClient implements SheetsClientInterface
{
    private const BASE_URL = 'https://sheets.googleapis.com/v4/spreadsheets';

    private const SCOPE = 'https://www.googleapis.com/auth/spreadsheets';

    private const MAX_RATE_LIMIT_RETRIES = 3;

    /** @var array<int, int> */
    private const RETRY_DELAYS_SECONDS = [2, 5, 10];

    /** @var array<string, int>|null */
    private ?array $sheetIdsCache = null;

    private ?string $accessTokenCache = null;

    public function isEnabled(): bool
    {
        return (bool) config('services.google_sheets.enabled', config('sheets.enabled', false));
    }

    public function checkConnection(): array
    {
        $spreadsheetId = $this->spreadsheetId();
        $token = $this->accessToken();

        $response = $this->sendWithRetry(fn (): Response => Http::withToken($token)
            ->timeout(20)
            ->get(self::BASE_URL."/{$spreadsheetId}", [
                'fields' => 'properties.title,sheets.properties.title',
            ]));

        if ($response->failed()) {
            throw new RuntimeException('Google Sheets API error: '.$response->body());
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

        $response = $this->sendWithRetry(fn (): Response => Http::withToken($this->accessToken())
            ->timeout(20)
            ->post(self::BASE_URL."/{$this->spreadsheetId()}:batchUpdate", [
                'requests' => $requests,
            ]));

        if ($response->failed()) {
            throw new RuntimeException('Failed to create Google Sheet tabs: '.$response->body());
        }

        $this->sheetIdsCache = null;
        Cache::forget($this->sheetIdsCacheKey());
    }

    public function replaceTab(string $tabName, array $rows): void
    {
        if ($this->resolveSheetId($tabName) === null) {
            $this->ensureTabsExist([$tabName]);
        }

        $spreadsheetId = $this->spreadsheetId();
        $token = $this->accessToken();
        $clearRange = $this->formatRange($tabName, 'A:Z');
        $encodedClearRange = rawurlencode($clearRange);

        $clearResponse = $this->sendWithRetry(fn (): Response => Http::withToken($token)
            ->timeout(20)
            ->withBody('{}', 'application/json')
            ->post(self::BASE_URL."/{$spreadsheetId}/values/{$encodedClearRange}:clear"));

        if ($clearResponse->failed()) {
            throw new RuntimeException("Failed to clear tab [{$tabName}]: ".$clearResponse->body());
        }

        if ($rows === []) {
            return;
        }

        $writeRange = $this->formatRange($tabName, 'A1');
        $encodedWriteRange = rawurlencode($writeRange);

        $updateResponse = $this->sendWithRetry(fn (): Response => Http::withToken($token)
            ->timeout(30)
            ->put(self::BASE_URL."/{$spreadsheetId}/values/{$encodedWriteRange}?valueInputOption=USER_ENTERED", [
                'range' => $writeRange,
                'majorDimension' => 'ROWS',
                'values' => $rows,
            ]));

        if ($updateResponse->failed()) {
            throw new RuntimeException("Failed to write tab [{$tabName}]: ".$updateResponse->body());
        }

        $formatCacheKey = 'google_sheets_formatted_layout_'.md5($spreadsheetId.':'.$tabName);
        $layoutHash = $this->computeFormatLayoutHash($rows);
        if (Cache::get($formatCacheKey) !== $layoutHash) {
            $this->formatTab($tabName, $rows);
            Cache::put($formatCacheKey, $layoutHash, now()->addHours(12));
        }
    }

    public function appendRow(string $tabName, array $row): ?int
    {
        if ($this->resolveSheetId($tabName) === null) {
            $this->ensureTabsExist([$tabName]);
        }

        $spreadsheetId = $this->spreadsheetId();
        $appendRange = $this->formatRange($tabName, 'A1');
        $encodedRange = rawurlencode($appendRange);

        $response = $this->sendWithRetry(fn (): Response => Http::withToken($this->accessToken())
            ->timeout(20)
            ->post(self::BASE_URL."/{$spreadsheetId}/values/{$encodedRange}:append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS", [
                'range' => $appendRange,
                'majorDimension' => 'ROWS',
                'values' => [$row],
            ]));

        if ($response->failed()) {
            throw new RuntimeException("Failed to append row to [{$tabName}]: ".$response->body());
        }

        $updatedRange = (string) ($response->json('updates.updatedRange') ?? '');
        if (preg_match('/!A(\d+):/', $updatedRange, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    public function updateRow(string $tabName, int $rowNumber, array $row): void
    {
        if ($this->resolveSheetId($tabName) === null) {
            $this->ensureTabsExist([$tabName]);
        }

        $spreadsheetId = $this->spreadsheetId();
        $range = $this->formatRange($tabName, "A{$rowNumber}");
        $encodedRange = rawurlencode($range);

        $response = $this->sendWithRetry(fn (): Response => Http::withToken($this->accessToken())
            ->timeout(20)
            ->put(self::BASE_URL."/{$spreadsheetId}/values/{$encodedRange}?valueInputOption=USER_ENTERED", [
                'range' => $range,
                'majorDimension' => 'ROWS',
                'values' => [$row],
            ]));

        if ($response->failed()) {
            throw new RuntimeException("Failed to update row {$rowNumber} in [{$tabName}]: ".$response->body());
        }
    }

    public function deleteRow(string $tabName, int $rowNumber): void
    {
        $spreadsheetId = $this->spreadsheetId();
        $encodedRange = rawurlencode($this->formatRange($tabName, "A{$rowNumber}:Z{$rowNumber}"));

        $response = $this->sendWithRetry(fn (): Response => Http::withToken($this->accessToken())
            ->timeout(20)
            ->withBody('{}', 'application/json')
            ->post(self::BASE_URL."/{$spreadsheetId}/values/{$encodedRange}:clear"));

        if ($response->failed()) {
            throw new RuntimeException("Failed to clear row {$rowNumber} in [{$tabName}]: ".$response->body());
        }
    }

    /**
     * Retry transient Google Sheets API rate-limit (429) and service-unavailable (503) responses.
     *
     * @param  callable(): Response  $request
     */
    private function sendWithRetry(callable $request): Response
    {
        $attempt = 0;

        while (true) {
            $response = $request();
            $status = $response->status();

            if (! in_array($status, [429, 503], true) || $attempt >= self::MAX_RATE_LIMIT_RETRIES) {
                return $response;
            }

            $retryAfter = (int) $response->header('Retry-After');
            $delay = $retryAfter > 0
                ? min(15, $retryAfter)
                : (self::RETRY_DELAYS_SECONDS[$attempt] ?? 10);

            sleep($delay);
            $attempt++;
        }
    }

    private function formatRange(string $tabName, string $cellRange): string
    {
        return sprintf("'%s'!%s", str_replace("'", "''", $tabName), $cellRange);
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
        if ($this->accessTokenCache !== null) {
            return $this->accessTokenCache;
        }

        $rawPath = (string) (config('services.google_sheets.service_account_json_path') ?: config('sheets.service_account_json_path'));
        $path = $rawPath !== '' && ! str_starts_with($rawPath, DIRECTORY_SEPARATOR)
            ? base_path($rawPath)
            : $rawPath;

        if ($path === '' || ! is_file($path)) {
            throw new RuntimeException('Google Service Account credentials file not found.');
        }

        $cacheKey = 'google_sheets_oauth_token_'.md5($path);

        $token = Cache::remember($cacheKey, now()->addMinutes(50), function () use ($path): string {
            $credentials = new ServiceAccountCredentials([self::SCOPE], $path);
            $tokenData = $credentials->fetchAuthToken();

            if (empty($tokenData['access_token'])) {
                throw new RuntimeException('Unable to fetch Google OAuth access token.');
            }

            return (string) $tokenData['access_token'];
        });

        return $this->accessTokenCache = $token;
    }

    /**
     * Apply header styling, freeze row 1, currency formatting, subtotal highlights, and column auto-resize.
     *
     * @param  array<int, array<int, scalar|null>>  $rows
     */
    private function formatTab(string $tabName, array $rows): void
    {
        $headers = $rows[0] ?? [];
        $rowCount = count($rows);
        $colCount = count($headers);
        if ($colCount === 0) {
            return;
        }

        $sheetId = $this->resolveSheetId($tabName);
        if ($sheetId === null) {
            return;
        }

        $requests = [
            [
                'updateSheetProperties' => [
                    'properties' => [
                        'sheetId' => $sheetId,
                        'gridProperties' => ['frozenRowCount' => 1],
                    ],
                    'fields' => 'gridProperties.frozenRowCount',
                ],
            ],
            [
                'updateDimensionProperties' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'dimension' => 'ROWS',
                        'startIndex' => 0,
                        'endIndex' => 1,
                    ],
                    'properties' => ['pixelSize' => 38],
                    'fields' => 'pixelSize',
                ],
            ],
            [
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 0,
                        'endRowIndex' => 1,
                        'startColumnIndex' => 0,
                        'endColumnIndex' => $colCount,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 0.118, 'green' => 0.161, 'blue' => 0.231],
                            'textFormat' => [
                                'foregroundColor' => ['red' => 1.0, 'green' => 1.0, 'blue' => 1.0],
                                'bold' => true,
                                'fontSize' => 10,
                            ],
                            'verticalAlignment' => 'MIDDLE',
                            'wrapStrategy' => 'OVERFLOW_CELL',
                            'padding' => ['top' => 8, 'bottom' => 8, 'left' => 10, 'right' => 10],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,textFormat,verticalAlignment,wrapStrategy,padding)',
                ],
            ],
        ];

        if ($rowCount > 1) {
            $requests[] = [
                'repeatCell' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => 1,
                        'endRowIndex' => $rowCount,
                        'startColumnIndex' => 0,
                        'endColumnIndex' => $colCount,
                    ],
                    'cell' => [
                        'userEnteredFormat' => [
                            'backgroundColor' => ['red' => 1.0, 'green' => 1.0, 'blue' => 1.0],
                            'verticalAlignment' => 'MIDDLE',
                            'wrapStrategy' => 'CLIP',
                            'padding' => ['top' => 6, 'bottom' => 6, 'left' => 10, 'right' => 10],
                            'textFormat' => [
                                'foregroundColor' => ['red' => 0.059, 'green' => 0.090, 'blue' => 0.165],
                                'bold' => false,
                                'fontSize' => 10,
                            ],
                        ],
                    ],
                    'fields' => 'userEnteredFormat(backgroundColor,verticalAlignment,wrapStrategy,padding,textFormat)',
                ],
            ];

            foreach ($this->detectSummaryRows($rows) as $rowIdx => $kind) {
                $bgColor = match ($kind) {
                    'daily' => ['red' => 0.945, 'green' => 0.961, 'blue' => 0.976],
                    'weekly' => ['red' => 0.878, 'green' => 0.949, 'blue' => 0.996],
                    'monthly' => ['red' => 0.996, 'green' => 0.953, 'blue' => 0.780],
                    default => ['red' => 0.886, 'green' => 0.910, 'blue' => 0.941],
                };

                $requests[] = [
                    'repeatCell' => [
                        'range' => [
                            'sheetId' => $sheetId,
                            'startRowIndex' => $rowIdx,
                            'endRowIndex' => $rowIdx + 1,
                            'startColumnIndex' => 0,
                            'endColumnIndex' => $colCount,
                        ],
                        'cell' => [
                            'userEnteredFormat' => [
                                'backgroundColor' => $bgColor,
                                'textFormat' => [
                                    'foregroundColor' => ['red' => 0.059, 'green' => 0.090, 'blue' => 0.165],
                                    'bold' => true,
                                    'fontSize' => 10,
                                ],
                            ],
                        ],
                        'fields' => 'userEnteredFormat(backgroundColor,textFormat)',
                    ],
                ];
            }

            foreach ($headers as $colIdx => $header) {
                $headerStr = (string) $header;
                if (str_contains($headerStr, '(IDR)')) {
                    $requests[] = [
                        'repeatCell' => [
                            'range' => [
                                'sheetId' => $sheetId,
                                'startRowIndex' => 1,
                                'endRowIndex' => $rowCount,
                                'startColumnIndex' => $colIdx,
                                'endColumnIndex' => $colIdx + 1,
                            ],
                            'cell' => [
                                'userEnteredFormat' => [
                                    'numberFormat' => [
                                        'type' => 'CURRENCY',
                                        'pattern' => '"Rp "#,##0',
                                    ],
                                    'horizontalAlignment' => 'RIGHT',
                                ],
                            ],
                            'fields' => 'userEnteredFormat(numberFormat,horizontalAlignment)',
                        ],
                    ];
                } elseif (in_array($headerStr, ['ID', 'Quantity', 'Current Stock', 'Minimum Stock', 'Paid Transactions', 'Item Count', 'Jumlah Transaksi'], true)) {
                    $requests[] = [
                        'repeatCell' => [
                            'range' => [
                                'sheetId' => $sheetId,
                                'startRowIndex' => 1,
                                'endRowIndex' => $rowCount,
                                'startColumnIndex' => $colIdx,
                                'endColumnIndex' => $colIdx + 1,
                            ],
                            'cell' => [
                                'userEnteredFormat' => [
                                    'horizontalAlignment' => 'RIGHT',
                                ],
                            ],
                            'fields' => 'userEnteredFormat(horizontalAlignment)',
                        ],
                    ];
                }
            }
        }

        $borderStyle = [
            'style' => 'SOLID',
            'color' => ['red' => 0.796, 'green' => 0.835, 'blue' => 0.882],
        ];

        $requests[] = [
            'updateBorders' => [
                'range' => [
                    'sheetId' => $sheetId,
                    'startRowIndex' => 0,
                    'endRowIndex' => max($rowCount, 1),
                    'startColumnIndex' => 0,
                    'endColumnIndex' => $colCount,
                ],
                'top' => $borderStyle,
                'bottom' => $borderStyle,
                'left' => $borderStyle,
                'right' => $borderStyle,
                'innerHorizontal' => $borderStyle,
                'innerVertical' => $borderStyle,
            ],
        ];

        $requests[] = [
            'autoResizeDimensions' => [
                'dimensions' => [
                    'sheetId' => $sheetId,
                    'dimension' => 'COLUMNS',
                    'startIndex' => 0,
                    'endIndex' => $colCount,
                ],
            ],
        ];

        $response = $this->sendWithRetry(fn (): Response => Http::withToken($this->accessToken())
            ->timeout(20)
            ->post(self::BASE_URL."/{$this->spreadsheetId()}:batchUpdate", [
                'requests' => $requests,
            ]));

        if ($response->failed()) {
            throw new RuntimeException("Failed to format tab [{$tabName}]: ".$response->body());
        }
    }

    private function resolveSheetId(string $tabName): ?int
    {
        if ($this->sheetIdsCache === null) {
            $cached = Cache::get($this->sheetIdsCacheKey());
            if (is_array($cached)) {
                $this->sheetIdsCache = $cached;
            }
        }

        if ($this->sheetIdsCache === null || ! array_key_exists($tabName, $this->sheetIdsCache)) {
            $response = $this->sendWithRetry(fn (): Response => Http::withToken($this->accessToken())
                ->timeout(20)
                ->get(self::BASE_URL."/{$this->spreadsheetId()}", [
                    'fields' => 'sheets.properties(sheetId,title)',
                ]));

            if ($response->failed()) {
                return null;
            }

            $map = [];
            foreach ($response->json('sheets', []) as $sheet) {
                $title = $sheet['properties']['title'] ?? null;
                $id = $sheet['properties']['sheetId'] ?? null;
                if (is_string($title) && is_int($id)) {
                    $map[$title] = $id;
                }
            }

            $this->sheetIdsCache = $map;
            Cache::put($this->sheetIdsCacheKey(), $map, now()->addMinutes(10));
        }

        return $this->sheetIdsCache[$tabName] ?? null;
    }

    private function sheetIdsCacheKey(): string
    {
        return 'google_sheets_tab_ids_'.md5($this->spreadsheetId());
    }

    /**
     * @param  array<int, array<int, scalar|null>>  $rows
     */
    private function computeFormatLayoutHash(array $rows): string
    {
        $headers = $rows[0] ?? [];

        return md5(json_encode([
            count($rows),
            count($headers),
            $this->detectSummaryRows($rows),
        ]) ?: '');
    }

    /**
     * Detect subtotal/total rows so they can be visually highlighted.
     *
     * @param  array<int, array<int, scalar|null>>  $rows
     * @return array<int, string> Map of 0-based row index => 'daily'|'weekly'|'monthly'|'total'
     */
    private function detectSummaryRows(array $rows): array
    {
        $summary = [];
        $count = count($rows);

        for ($i = 1; $i < $count; $i++) {
            $row = $rows[$i];
            $labels = [
                trim((string) ($row[0] ?? '')),
                trim((string) ($row[1] ?? '')),
                trim((string) ($row[2] ?? '')),
                trim((string) ($row[3] ?? '')),
            ];

            foreach ($labels as $label) {
                if ($label === '') {
                    continue;
                }

                if (str_starts_with($label, 'SUBTOTAL HARIAN')) {
                    $summary[$i] = 'daily';
                    break;
                }
                if (str_starts_with($label, 'SUBTOTAL MINGGUAN')) {
                    $summary[$i] = 'weekly';
                    break;
                }
                if (str_starts_with($label, 'SUBTOTAL BULANAN')) {
                    $summary[$i] = 'monthly';
                    break;
                }
                if ($label === 'GRAND TOTAL' || $label === 'TOTAL' || str_starts_with($label, 'TOTAL (') || $label === 'SUBTOTAL PER CATEGORY') {
                    $summary[$i] = 'total';
                    break;
                }
            }
        }

        return $summary;
    }
}
