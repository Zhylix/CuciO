<?php

namespace App\Exports;

use App\Services\ReportService;
use App\Support\Currency;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExecutiveSummarySheetExport implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /** @var array<int, int> */
    private array $sectionHeaderRows = [];

    private int $tableHeaderRow = 0;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        private readonly array $payload
    ) {}

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $p = $this->payload;
        $langMode = (string) ($p['report_lang'] ?? app()->getLocale());
        $reportMode = (string) ($p['report_mode'] ?? 'detailed');
        $isSimple = $reportMode === 'simple';
        $tr = static fn (string $key, array $replace = []): string => ReportService::tr($key, $replace, $langMode);

        $summary = $p['summary'];
        $movement = $p['movement'];
        $dataset = $p['dataset'];
        $ie = $p['income_vs_expense'] ?? null;
        $arrivals = $p['customer_arrivals'] ?? null;
        $dateFormat = $langMode === 'en' ? 'Y-m-d' : 'd/m/Y';

        $rows = [];
        $badgeKey = $isSimple ? 'reports.executive.simple_badge' : 'reports.executive.badge';
        $rows[] = [$p['business_name'].' — '.$tr($badgeKey)];
        $rows[] = [$tr('reports.executive.subject'), $dataset['title'], '', $tr('reports.executive.doc_number'), $p['doc_number']];
        $rows[] = [$tr('reports.executive.to_label'), $p['recipient'], '', $tr('reports.period'), $p['start_date'].' '.$tr('reports.to').' '.$p['end_date']];
        $rows[] = [$tr('reports.executive.prepared_by'), $p['prepared_by_name'].' ('.$p['prepared_by_role'].')', '', $tr('reports.generated_at'), $p['generated_at']];
        $rows[] = [''];

        $this->sectionHeaderRows[] = count($rows) + 1;
        $rows[] = [$tr('reports.executive.section_summary')];
        $rows[] = [$tr('reports.headers.metric'), $tr('reports.headers.amount'), $tr('reports.headers.notes')];
        if (! $isSimple) {
            $rows[] = [$tr('reports.rows.gross_revenue'), Currency::idr($summary['gross_revenue']), $tr('reports.executive.paid_tx_short', ['count' => $summary['paid_transactions']])];
            $rows[] = [$tr('reports.rows.total_discounts'), Currency::idr($summary['total_discount']), '-'];
        }
        $rows[] = [$tr('reports.analytics.total_income'), Currency::idr($summary['net_revenue']), $tr('reports.executive.paid_tx_short', ['count' => $summary['paid_transactions']])];
        $rows[] = [$tr('reports.analytics.operational_expenses'), Currency::idr($summary['total_expenses']), '-'];
        $rows[] = [$tr('reports.analytics.washer_commissions'), Currency::idr($summary['washer_commissions']), '-'];
        $totalOutflow = (int) $summary['total_expenses'] + (int) $summary['washer_commissions'];
        $rows[] = [$tr('reports.analytics.total_outflow'), Currency::idr($totalOutflow), '-'];
        $netProfit = (int) $summary['net_profit'];
        $statusKey = $netProfit > 0 ? 'reports.analytics.status_profit' : ($netProfit < 0 ? 'reports.analytics.status_loss' : 'reports.analytics.status_breakeven');
        $rows[] = [
            $tr('reports.analytics.net_result_label'),
            $netProfit > 0 ? '+'.Currency::idr($netProfit) : Currency::idr($netProfit),
            $tr($statusKey).' · '.$tr('reports.executive.profit_margin').': '.$p['profit_margin'].'%',
        ];
        if (! $isSimple) {
            $rows[] = [$tr('reports.rows.receivables'), Currency::idr($summary['unpaid_completed_amount']), $tr('reports.not_in_net_revenue', ['count' => $summary['unpaid_completed_count']])];
        }
        $rows[] = [''];

        if (is_array($arrivals) && ! empty($arrivals['rows'])) {
            $this->sectionHeaderRows[] = count($rows) + 1;
            $rows[] = [$tr('reports.executive.section_customer_arrivals')];
            $rows[] = [
                $tr('reports.headers.date'),
                $tr('reports.analytics.col_customers'),
                $tr('reports.analytics.prev_day_customers'),
                $tr('reports.analytics.col_dod_pct'),
                $tr('reports.analytics.col_share_pct'),
            ];
            foreach ($arrivals['rows'] as $aRow) {
                $dod = (float) $aRow['dod_percent'];
                $rows[] = [
                    Carbon::parse((string) $aRow['date'])->format($dateFormat),
                    (int) $aRow['customers'],
                    (int) $aRow['previous_customers'],
                    ($dod > 0 ? '+' : '').$dod.'%',
                    $aRow['share_percent'].'%',
                ];
            }
            $rows[] = [''];
        }

        if ($isSimple) {
            $rows[] = [$tr('reports.executive.sign_prepared'), '', '', $tr('reports.executive.sign_approved')];
            $rows[] = [''];
            $rows[] = [''];
            $rows[] = [$p['prepared_by_name'], '', '', '( ______________________ )'];
            $rows[] = [$p['prepared_by_role'], '', '', $tr('reports.executive.sign_boss_title')];

            return array_map(
                fn (array $row): array => array_map($this->sanitizeCell(...), $row),
                $rows
            );
        }

        $this->sectionHeaderRows[] = count($rows) + 1;
        $rows[] = [$tr('reports.executive.section_daily_delta')];

        if (is_array($p['today_comparison'])) {
            $tc = $p['today_comparison'];
            $rows[] = [
                $tr('reports.executive.today_vs_yesterday'),
                Currency::idr((int) $tc['total']),
                $tr('sales.previous').': '.Currency::idr((int) $tc['previous']),
                $this->formatDelta((int) $tc['difference']),
                $this->formatTrend((string) $tc['trend'], $tc['percent'], $langMode),
            ];
        }

        if (is_array($p['yesterday_comparison'])) {
            $yc = $p['yesterday_comparison'];
            $rows[] = [
                $tr('reports.executive.yesterday_vs_prev').' ('.Carbon::parse((string) $yc['key'])->format($dateFormat).')',
                Currency::idr((int) $yc['total']),
                $tr('sales.previous').': '.Currency::idr((int) $yc['previous']),
                $this->formatDelta((int) $yc['difference']),
                $this->formatTrend((string) $yc['trend'], $yc['percent'], $langMode),
            ];
        }

        $rows[] = [
            $tr('reports.executive.period_trend_recap'),
            $tr('sales.days_up_count', ['count' => $movement['up_days']]),
            $tr('sales.days_down_count', ['count' => $movement['down_days']]),
            $tr('sales.days_same_count', ['count' => $movement['same_days']]),
            $tr('reports.executive.avg_daily_income').': '.Currency::idr($movement['average_daily']),
        ];
        $rows[] = [''];

        $this->sectionHeaderRows[] = count($rows) + 1;
        $rows[] = [$tr('reports.executive.section_detail', ['title' => $dataset['title']])];
        $this->tableHeaderRow = count($rows) + 1;
        $rows[] = $dataset['headers'];

        foreach ($dataset['rows'] as $detailRow) {
            $rows[] = $detailRow;
        }

        $rows[] = [''];
        $this->sectionHeaderRows[] = count($rows) + 1;
        $rows[] = [$tr('reports.executive.section_notes')];
        foreach ($p['executive_notes'] as $idx => $note) {
            $rows[] = [($idx + 1).'. '.$note];
        }

        $rows[] = [''];
        $rows[] = [$tr('reports.executive.sign_prepared'), '', '', $tr('reports.executive.sign_approved')];
        $rows[] = [''];
        $rows[] = [''];
        $rows[] = [$p['prepared_by_name'], '', '', '( ______________________ )'];
        $rows[] = [$p['prepared_by_role'], '', '', $tr('reports.executive.sign_boss_title')];

        return array_map(
            fn (array $row): array => array_map($this->sanitizeCell(...), $row),
            $rows
        );
    }

    public function title(): string
    {
        $langMode = (string) ($this->payload['report_lang'] ?? app()->getLocale());
        $isSimple = (string) ($this->payload['report_mode'] ?? 'detailed') === 'simple';

        if ($isSimple) {
            $raw = $langMode === 'bilingual'
                ? 'Laporan Ringkas - Simple'
                : ReportService::tr('reports.executive.sheet_simple', [], $langMode);

            return $this->cleanSheetTitle($raw);
        }

        $raw = $langMode === 'bilingual'
            ? 'Laporan Atasan - Exec Report'
            : ReportService::tr('reports.executive.sheet_executive', [], $langMode);

        return $this->cleanSheetTitle($raw);
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $styles = [
            1 => [
                'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            ],
            7 => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            ],
        ];

        foreach ($this->sectionHeaderRows as $rowIndex) {
            $styles[$rowIndex] = [
                'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0F172A']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DBEAFE']],
            ];
        }

        if ($this->tableHeaderRow > 0) {
            $styles[$this->tableHeaderRow] = [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            ];
        }

        return $styles;
    }

    private function formatDelta(int $diff): string
    {
        return $diff > 0 ? '+'.Currency::idr($diff) : Currency::idr($diff);
    }

    private function formatTrend(string $trend, float|int|null $percent, string $langMode): string
    {
        $label = ReportService::tr('sales.'.$trend, [], $langMode);
        if ($percent === null) {
            return $label;
        }

        $sign = $percent > 0 ? '+' : '';

        return sprintf('%s (%s%s%%)', $label, $sign, (string) $percent);
    }

    private function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || $value === '-') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1 && ! is_numeric($value)) {
            return "'".$value;
        }

        return $value;
    }

    private function cleanSheetTitle(string $title): string
    {
        $cleaned = str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $title);

        return substr(trim($cleaned), 0, 31) ?: 'Executive Report';
    }
}
