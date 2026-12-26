<?php

namespace App\Exports;

use App\Services\ReportService;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ExecutiveReportExport implements Export, WithMultipleSheets
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        private readonly array $payload
    ) {}

    /**
     * @return array<int, Export>
     */
    public function sheets(): array
    {
        $dataset = $this->payload['dataset'];
        $langMode = (string) ($this->payload['report_lang'] ?? app()->getLocale());
        $reportMode = (string) ($this->payload['report_mode'] ?? 'detailed');

        if ($reportMode === 'simple') {
            return [
                new ExecutiveSummarySheetExport($this->payload),
            ];
        }

        $rawSheetTitle = $langMode === 'bilingual'
            ? 'Data Detail - Report Data'
            : ReportService::tr('reports.executive.sheet_raw_data', [], $langMode);

        return [
            new ExecutiveSummarySheetExport($this->payload),
            new DailyIncomeDeltaSheetExport($this->payload['daily_rows'], $langMode),
            new CarWashReportExport(
                $rawSheetTitle,
                $dataset['headers'],
                $dataset['rows']
            ),
        ];
    }
}
