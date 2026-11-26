<?php

namespace App\Http\Controllers;

use App\Models\ServicePriceRequest;
use App\Models\Transaction;
use App\Services\ReportService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reportService): View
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

        return view('dashboard', compact(
            'stats',
            'todayTransactions',
            'activeQueueCount',
            'lowStockItems',
            'pendingPriceRequests',
            'recentTransactions'
        ));
    }
}
