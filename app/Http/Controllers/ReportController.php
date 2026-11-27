<?php

namespace App\Http\Controllers;

use App\Exports\CarWashReportExport;
use App\Models\Washer;
use App\Services\ReportService;
use App\Support\DateTimeHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reportService): View
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$type, $startDate, $endDate, $washerId] = $this->resolveParams($request);

        $summary = $reportService->getSummary($startDate, $endDate);
        $dataset = $reportService->getReportDataset($type, $startDate, $endDate, $washerId);
        $reportTypes = ReportService::localizedReportTypes();
        $washers = Washer::orderBy('name')->get(['id', 'name']);

        return view('reports.index', compact('type', 'summary', 'dataset', 'reportTypes', 'washers', 'washerId'));
    }

    public function exportExcel(Request $request, ReportService $reportService): BinaryFileResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$type, $startDate, $endDate, $washerId] = $this->resolveParams($request);
        $dataset = $reportService->getReportDataset($type, $startDate, $endDate, $washerId);

        $filename = sprintf('%s_%s_to_%s.xlsx', $type, $startDate->toDateString(), $endDate->toDateString());

        return Excel::download(
            new CarWashReportExport($dataset['title'], $dataset['headers'], $dataset['rows']),
            $filename
        );
    }

    public function exportPdf(Request $request, ReportService $reportService): Response
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$type, $startDate, $endDate, $washerId] = $this->resolveParams($request);
        $dataset = $reportService->getReportDataset($type, $startDate, $endDate, $washerId);
        $dateFormat = app()->getLocale() === 'id' ? 'd/m/Y' : 'Y-m-d';
        $dateTimeFormat = app()->getLocale() === 'id' ? 'd/m/Y H:i:s' : 'Y-m-d H:i:s';

        $pdf = Pdf::loadView('reports.pdf', [
            'dataset' => $dataset,
            'startDate' => $startDate->format($dateFormat),
            'endDate' => $endDate->format($dateFormat),
            'generatedAt' => DateTimeHelper::formatDisplay(now(), $dateTimeFormat) . ' WIB',
        ]);

        $filename = sprintf('%s_%s_to_%s.pdf', $type, $startDate->toDateString(), $endDate->toDateString());

        return $pdf->download($filename);
    }

    private function resolveParams(Request $request): array
    {
        $type = (string) $request->input('type', 'daily_income');
        if (! array_key_exists($type, ReportService::REPORT_TYPES)) {
            $type = 'daily_income';
        }

        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->string('start_date'))
            : now()->startOfMonth();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->string('end_date'))
            : now();

        if ($endDate->lt($startDate)) {
            $endDate = $startDate->copy();
        }

        $washerId = $request->filled('washer_id') ? $request->integer('washer_id') : null;

        return [$type, $startDate, $endDate, $washerId];
    }
}
