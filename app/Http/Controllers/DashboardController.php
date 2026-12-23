<?php

namespace App\Http\Controllers;

use App\Models\ServicePriceRequest;
use App\Models\Transaction;
use App\Services\ReportService;
use App\Services\SalesReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reportService, SalesReportService $salesReportService): View
    {
        $user = $request->user();
        $canViewReports = (bool) $user?->can('reports.view');
        $canViewTransactions = (bool) $user?->can('transactions.view');
        $canViewInventory = (bool) $user?->can('inventory.view');
        $canManageServices = (bool) $user?->can('services.manage');

        $stats = $canViewReports
            ? $reportService->getDashboardStats()
            : [
                'today' => ['revenue' => 0, 'expenses' => 0, 'profit' => 0],
                'week' => ['revenue' => 0, 'expenses' => 0, 'profit' => 0],
                'month' => ['revenue' => 0, 'expenses' => 0, 'profit' => 0],
                'chart_30_days' => [],
                'top_services' => collect(),
            ];

        $todayTransactions = $canViewTransactions
            ? Transaction::query()
                ->whereBetween('transaction_at', [now()->startOfDay(), now()->endOfDay()])
                ->count()
            : 0;

        $activeQueueCount = 0;
        $unpaidCompletedCount = 0;
        $unpaidCompletedAmount = 0;

        if ($canViewTransactions) {
            $queueAndUnpaid = Transaction::query()
                ->where(function ($q): void {
                    $q->whereIn('wash_status', ['waiting', 'washing', 'ready'])
                        ->orWhere(function ($sub): void {
                            $sub->where('wash_status', 'completed')
                                ->where('payment_status', 'unpaid');
                        });
                })
                ->selectRaw(
                    "SUM(CASE WHEN wash_status IN ('waiting', 'washing', 'ready') THEN 1 ELSE 0 END) as active_queue_count,
                    SUM(CASE WHEN wash_status = 'completed' AND payment_status = 'unpaid' THEN 1 ELSE 0 END) as unpaid_completed_count,
                    COALESCE(SUM(CASE WHEN wash_status = 'completed' AND payment_status = 'unpaid' THEN total_amount ELSE 0 END), 0) as unpaid_completed_amount"
                )
                ->first();

            $activeQueueCount = (int) ($queueAndUnpaid->active_queue_count ?? 0);
            $unpaidCompletedCount = (int) ($queueAndUnpaid->unpaid_completed_count ?? 0);
            $unpaidCompletedAmount = (int) ($queueAndUnpaid->unpaid_completed_amount ?? 0);
        }

        $lowStockItems = $canViewInventory
            ? $reportService->getLowStockItems()
            : collect();

        $pendingPriceRequests = $canManageServices
            ? ServicePriceRequest::with(['service', 'requester'])
                ->where('status', 'pending')
                ->latest()
                ->limit(5)
                ->get()
            : collect();

        $recentTransactions = $canViewTransactions
            ? Transaction::with(['vehicleType', 'washer', 'cashier'])
                ->latest('transaction_at')
                ->limit(8)
                ->get()
            : collect();

        $salesComparisons = $canViewReports
            ? $salesReportService->getComparisons()
            : [];

        $dailyDeltaRows = $canViewReports
            ? $salesReportService->getDailyRows(14)
            : collect();

        $dailyDeltaMovement = $canViewReports
            ? $salesReportService->getDailyMovementSummary($dailyDeltaRows)
            : [];

        return view('dashboard', compact(
            'salesComparisons',
            'dailyDeltaRows',
            'dailyDeltaMovement',
            'stats',
            'todayTransactions',
            'activeQueueCount',
            'lowStockItems',
            'pendingPriceRequests',
            'recentTransactions',
            'unpaidCompletedCount',
            'unpaidCompletedAmount'
        ));
    }
}
