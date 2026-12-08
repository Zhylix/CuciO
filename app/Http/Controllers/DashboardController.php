<?php

namespace App\Http\Controllers;

use App\Models\ServicePriceRequest;
use App\Models\Transaction;
use App\Services\ReportService;
use App\Services\SalesReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reportService, SalesReportService $salesReportService): View
    {
        $stats = $reportService->getDashboardStats();

        $todayTransactions = Transaction::query()
            ->whereDate('transaction_at', now()->toDateString())
            ->count();

        $activeQueueCount = Transaction::query()
            ->whereIn('wash_status', ['waiting', 'washing', 'ready'])
            ->count();

        $lowStockItems = $reportService->getLowStockItems();

        $pendingPriceRequests = ServicePriceRequest::with(['service', 'requester'])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        $recentTransactions = Transaction::with(['vehicleType', 'washer', 'cashier'])
            ->latest('transaction_at')
            ->limit(8)
            ->get();

        $unpaidCompletedStats = Transaction::query()
            ->where('wash_status', 'completed')
            ->where('payment_status', 'unpaid')
            ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_amount')
            ->first();

        $unpaidCompletedCount = (int) ($unpaidCompletedStats->total_count ?? 0);
        $unpaidCompletedAmount = (int) ($unpaidCompletedStats->total_amount ?? 0);

        $salesComparisons = $salesReportService->getComparisons();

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
