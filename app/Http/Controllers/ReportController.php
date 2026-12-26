<?php

namespace App\Http\Controllers;

use App\Exports\ExecutiveReportExport;
use App\Models\Washer;
use App\Services\ReportService;
use App\Services\SalesReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService, SalesReportService $salesReportService): View
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$type, $startDate, $endDate, $washerId, $reportLang, $reportMode] = $this->resolveParams($request);

        $summary = $reportService->getSummary($startDate, $endDate);
        $dataset = $reportService->getReportDataset($type, $startDate, $endDate, $washerId, $summary);
        $incomeVsExpense = $reportService->getIncomeVsExpenseAnalysis($startDate, $endDate, $summary);
        $customerArrivals = $reportService->getDailyCustomerArrivalAnalytics($startDate, $endDate);
        $reportTypes = ReportService::localizedReportTypes();
        $washers = Washer::orderBy('name')->get(['id', 'name']);

        $dailyDeltaRows = $type === 'daily_income'
            ? $salesReportService->getDailyComparisonRange($startDate, $endDate)
            : collect();
        $dailyDeltaMovement = $type === 'daily_income'
            ? $salesReportService->getDailyMovementSummary($dailyDeltaRows)
            : [];

        return view('reports.index', compact(
            'type',
            'summary',
            'dataset',
            'incomeVsExpense',
            'customerArrivals',
            'reportTypes',
            'washers',
            'washerId',
            'reportLang',
            'reportMode',
            'dailyDeltaRows',
            'dailyDeltaMovement'
        ));
    }

    public function exportExcel(Request $request, ReportService $reportService, SalesReportService $salesReportService): BinaryFileResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$type, $startDate, $endDate, $washerId, $reportLang, $reportMode] = $this->resolveParams($request);
        $payload = $reportService->buildExecutiveReportPayload(
            $type,
            $startDate,
            $endDate,
            $washerId,
            $request->user(),
            $salesReportService,
            $reportLang,
            $reportMode
        );

        $filename = $this->buildExportFilename($reportLang, $type, $startDate, $endDate, 'xlsx', $reportMode);

        return Excel::download(
            new ExecutiveReportExport($payload),
            $filename
        );
    }

    public function exportPdf(Request $request, ReportService $reportService, SalesReportService $salesReportService): Response
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$type, $startDate, $endDate, $washerId, $reportLang, $reportMode] = $this->resolveParams($request);
        $payload = $reportService->buildExecutiveReportPayload(
            $type,
            $startDate,
            $endDate,
            $washerId,
            $request->user(),
            $salesReportService,
            $reportLang,
            $reportMode
        );

        $viewName = $reportMode === 'simple' ? 'reports.pdf-simple' : 'reports.pdf';

        $pdf = Pdf::loadView($viewName, [
            'payload' => $payload,
            'dataset' => $payload['dataset'],
            'startDate' => $payload['start_date'],
            'endDate' => $payload['end_date'],
            'generatedAt' => $payload['generated_at'],
        ]);

        $filename = $this->buildExportFilename($reportLang, $type, $startDate, $endDate, 'pdf', $reportMode);

        return $pdf->download($filename);
    }

    private function buildExportFilename(string $reportLang, string $type, Carbon $startDate, Carbon $endDate, string $extension, string $reportMode = 'detailed'): string
    {
        $prefix = match ($reportLang) {
            'en' => 'executive_report',
            'bilingual' => 'laporan_atasan_executive_report',
            default => 'laporan_atasan',
        };

        $modeSuffix = $reportMode === 'simple' ? '_simple' : '';

        return sprintf('%s_%s%s_%s_to_%s.%s', $prefix, $type, $modeSuffix, $startDate->toDateString(), $endDate->toDateString(), $extension);
    }

    /**
     * @return array{0: string, 1: Carbon, 2: Carbon, 3: ?int, 4: string, 5: string}
     */
    private function resolveParams(Request $request): array
    {
        $request->validate([
            'type' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'washer_id' => ['nullable', 'integer', 'min:1'],
            'report_lang' => ['nullable', 'string', 'in:id,en,bilingual'],
            'report_mode' => ['nullable', 'string', 'in:detailed,simple'],
        ]);

        $type = (string) $request->input('type', 'daily_income');
        if (! array_key_exists($type, ReportService::REPORT_TYPES)) {
            $type = 'daily_income';
        }

        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->string('start_date'))->startOfDay()
            : now()->startOfMonth();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->string('end_date'))->endOfDay()
            : now();

        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy()->endOfDay();
        }

        if ($startDate->diffInDays($endDate) > 366) {
            $endDate = $startDate->copy()->addDays(366)->endOfDay();
        }

        $washerId = $request->filled('washer_id') ? $request->integer('washer_id') : null;

        $defaultLang = in_array(app()->getLocale(), ['id', 'en'], true) ? app()->getLocale() : 'id';
        $reportLang = $request->filled('report_lang')
            ? (string) $request->input('report_lang')
            : $defaultLang;

        $reportMode = $request->filled('report_mode')
            ? (string) $request->input('report_mode')
            : 'detailed';

        return [$type, $startDate, $endDate, $washerId, $reportLang, $reportMode];
    }
}
