@extends('layouts.app')

@section('title', __('app.dashboard'))

@section('content')
<div class="space-y-6">
    <!-- Period Metrics: Today, Week, Month -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach([
            ['label_rev' => __('app.today_revenue'), 'label_exp' => __('app.today_expenses'), 'label_prof' => __('app.today_profit'), 'data' => $stats['today']],
            ['label_rev' => __('app.week_revenue'), 'label_exp' => __('app.week_expenses'), 'label_prof' => __('app.week_profit'), 'data' => $stats['week']],
            ['label_rev' => __('app.month_revenue'), 'label_exp' => __('app.month_expenses'), 'label_prof' => __('app.month_profit'), 'data' => $stats['month']],
        ] as $card)
            <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-2">
                <div class="text-xs font-medium text-slate-500">{{ $card['label_rev'] }}</div>
                <div class="text-xl font-bold text-slate-900">{{ \App\Support\Currency::idr($card['data']['revenue']) }}</div>
                <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-100">
                    <span class="text-rose-600">{{ $card['label_exp'] }}: {{ \App\Support\Currency::idr($card['data']['expenses']) }}</span>
                    <span class="font-semibold {{ $card['data']['profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                        {{ $card['label_prof'] }}: {{ \App\Support\Currency::idr($card['data']['profit']) }}
                    </span>
                </div>
            </div>
        @endforeach
    </div>

    <!-- 30-Day Chart & Top Services -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-semibold text-slate-800 mb-4">{{ __('app.chart_30_days') }}</h2>
            <div class="h-64">
                <canvas id="carwash30DayChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-semibold text-slate-800 mb-4">{{ __('app.top_services') }}</h2>
            @if($stats['top_services']->isEmpty())
                <p class="text-sm text-slate-500">{{ __('app.no_data') }}</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach($stats['top_services'] as $svc)
                        <li class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-medium text-slate-800">{{ $svc->service_name }}</div>
                                <div class="text-xs text-slate-500">{{ $svc->qty_sold }}x</div>
                            </div>
                            <span class="font-semibold text-sky-700">{{ \App\Support\Currency::idr($svc->revenue) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Low Stock Alerts -->
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-semibold text-slate-800">{{ __('app.low_stock_alerts') }}</h2>
                @can('inventory.view')
                    <a href="{{ route('inventory-items.index') }}" class="text-xs text-sky-600 hover:underline">{{ __('app.view_all') }}</a>
                @endcan
            </div>
            @if($lowStockItems->isEmpty())
                <p class="text-sm text-slate-500">{{ __('app.no_data') }}</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach($lowStockItems as $item)
                        <li class="py-2.5 flex items-center justify-between">
                            <div>
                                <div class="font-medium text-slate-800">{{ $item->name }}</div>
                                <div class="text-xs text-slate-500">{{ $item->sku }}</div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">
                                {{ $item->current_stock }} / {{ $item->min_stock }} {{ $item->unit }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- Pending Price Requests -->
        @can('services.manage')
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-slate-800">{{ __('app.pending_price_requests') }}</h2>
                    <a href="{{ route('price-requests.index') }}" class="text-xs text-sky-600 hover:underline">{{ __('app.view_all') }}</a>
                </div>
                @if($pendingPriceRequests->isEmpty())
                    <p class="text-sm text-slate-500">{{ __('app.no_data') }}</p>
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach($pendingPriceRequests as $req)
                            <li class="py-2.5 flex items-center justify-between">
                                <div>
                                    <div class="font-medium text-slate-800">{{ $req->service?->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $req->requester?->name }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-slate-400 line-through">{{ \App\Support\Currency::idr($req->current_price) }}</div>
                                    <div class="font-semibold text-amber-600">{{ \App\Support\Currency::idr($req->proposed_price) }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endcan
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('carwash30DayChart');
    if (!ctx || typeof window.Chart === 'undefined') return;

    const rows = @json($stats['chart_30_days']);
    new window.Chart(ctx, {
        type: 'line',
        data: {
            labels: rows.map(r => r.date),
            datasets: [
                {
                    label: @json(__('app.today_revenue')),
                    data: rows.map(r => r.net_revenue),
                    borderColor: '#0284c7',
                    backgroundColor: 'rgba(2, 132, 199, 0.1)',
                    tension: 0.3,
                    fill: true,
                },
                {
                    label: @json(__('app.today_expenses')),
                    data: rows.map(r => r.expenses),
                    borderColor: '#e11d48',
                    backgroundColor: 'rgba(225, 29, 72, 0.08)',
                    tension: 0.3,
                    fill: true,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    ticks: {
                        callback: (value) => window.formatRupiah ? window.formatRupiah(value) : ('Rp ' + new Intl.NumberFormat('id-ID').format(value)),
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${window.formatRupiah ? window.formatRupiah(context.parsed.y) : ('Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y))}`,
                    }
                }
            }
        }
    });
});
</script>
@endsection
