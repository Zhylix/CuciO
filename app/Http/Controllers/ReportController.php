<?php

namespace App\Http\Controllers;

use App\Exports\CarWashReportExport;
use App\Services\ReportService;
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

        [$type, $startDate, $endDate] = $this->resolveParams($request);

        $summary = $reportService->getSummary($startDate, $endDate);
        $dataset = $reportService->getReportDataset($type, $startDate, $endDate);
        $reportTypes = ReportService::REPORT_TYPES;

        return view('reports.index', compact('type', 'summary', 'dataset', 'reportTypes'));
    }

    public function exportExcel(Request $request, ReportService $reportService): BinaryFileResponse
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$type, $startDate, $endDate] = $this->resolveParams($request);
        $dataset = $reportService->getReportDataset($type, $startDate, $endDate);

        $filename = sprintf('%s_%s_to_%s.xlsx', $type, $startDate->toDateString(), $endDate->toDateString());

        return Excel::download(
            new CarWashReportExport($dataset['title'], $dataset['headers'], $dataset['rows']),
            $filename
        );
    }

    public function exportPdf(Request $request, ReportService $reportService): Response
    {
        abort_unless($request->user()?->hasAnyRole(['owner', 'manager']), 403);

        [$type, $startDate, $endDate] = $this->resolveParams($request);
        $dataset = $reportService->getReportDataset($type, $startDate, $endDate);

        $pdf = Pdf::loadView('reports.pdf', [
            'dataset' => $dataset,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'generatedAt' => now('Asia/Jakarta')->format('Y-m-d H:i:s') . ' WIB',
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

        return [$type, $startDate, $endDate];
    }
}
