<?php

namespace App\Http\Controllers;

use App\Services\SalesReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function index(Request $request, SalesReportService $sales): View
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly'], true)
            ? $request->query('period')
            : 'daily';

        $rows = match ($period) {
            'weekly' => $sales->getWeeklyRows(26),
            'monthly' => $sales->getMonthlyRows(12),
            default => $sales->getDailyRows(60),
        };

        $dailyChartRows = $sales->getDailyRows(30);
        $dailyMovement = $sales->getDailyMovementSummary($dailyChartRows);

        return view('sales.index', [
            'period' => $period,
            'rows' => $rows->reverse()->values(), // newest first
            'comparisons' => $sales->getComparisons(),
            'dailyChartRows' => $dailyChartRows,
            'dailyMovement' => $dailyMovement,
        ]);
    }
}
