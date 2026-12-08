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
            ? Transaction::query()->whereDate('transaction_at', now()->toDateString())->count()
            : 0;

        $activeQueueCount = $canViewTransactions
            ? Transaction::query()->whereIn('wash_status', ['waiting', 'washing', 'ready'])->count()
            : 0;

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

        $unpaidCompletedCount = 0;
        $unpaidCompletedAmount = 0;

        if ($canViewTransactions) {
            $unpaidCompletedStats = Transaction::query()
                ->where('wash_status', 'completed')
                ->where('payment_status', 'unpaid')
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_amount')
                ->first();

            $unpaidCompletedCount = (int) ($unpaidCompletedStats->total_count ?? 0);
            $unpaidCompletedAmount = (int) ($unpaidCompletedStats->total_amount ?? 0);
        }

        $salesComparisons = $canViewReports
            ? $salesReportService->getComparisons()
            : [];

        return view('dashboard', compact(
            'salesComparisons',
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
