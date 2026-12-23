<?php

namespace App\Exports;

use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DailyIncomeDeltaSheetExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, array<string, mixed>>  $dailyRows
     */
    public function __construct(
        private readonly Collection $dailyRows,
        private readonly string $langMode = 'id'
    ) {}

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        $tr = fn (string $key): string => ReportService::tr($key, [], $this->langMode);

        return [
            $tr('reports.headers.date'),
            $tr('reports.headers.paid_transactions'),
            $tr('reports.headers.net_revenue'),
            $tr('reports.headers.prev_day_revenue'),
            $tr('sales.increase_label').' (IDR)',
            $tr('sales.decrease_label').' (IDR)',
            $tr('reports.headers.daily_delta'),
            $tr('sales.change').' (%)',
            $tr('reports.headers.status'),
        ];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $dateFormat = $this->langMode === 'en' ? 'Y-m-d' : 'd/m/Y';

        return $this->dailyRows->map(function (array $row) use ($dateFormat): array {
            $diff = (int) $row['difference'];

            return [
                Carbon::parse((string) $row['key'])->format($dateFormat),
                (int) $row['transactions'],
                (int) $row['total'],
                (int) $row['previous'],
                $diff > 0 ? $diff : 0,
                $diff < 0 ? $diff : 0,
                $diff,
                $row['percent'] ?? '-',
                ReportService::tr('sales.'.$row['trend'], [], $this->langMode),
            ];
        })->values()->all();
    }

    public function title(): string
    {
        $raw = $this->langMode === 'bilingual'
            ? 'Grafik Harian - Daily Chart'
            : ReportService::tr('reports.executive.sheet_daily_delta', [], $this->langMode);

        $cleaned = str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $raw);

        return substr(trim($cleaned), 0, 31) ?: 'Daily Delta';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            ],
        ];
    }
}
