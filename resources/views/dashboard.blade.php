@extends('layouts.app')

@section('title', __('app.dashboard'))

@section('content')
<div class="space-y-6">
    <!-- Period Metrics: Today, Week, Month -->
    @can('reports.view')
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach([
                ['label_rev' => __('app.today_revenue'), 'label_exp' => __('app.today_expenses'), 'label_prof' => __('app.today_profit'), 'data' => $stats['today'], 'accent' => 'brand'],
                ['label_rev' => __('app.week_revenue'), 'label_exp' => __('app.week_expenses'), 'label_prof' => __('app.week_profit'), 'data' => $stats['week'], 'accent' => 'indigo'],
                ['label_rev' => __('app.month_revenue'), 'label_exp' => __('app.month_expenses'), 'label_prof' => __('app.month_profit'), 'data' => $stats['month'], 'accent' => 'emerald'],
            ] as $card)
                <x-stat-card
                    :label="$card['label_rev']"
                    :value="\App\Support\Currency::idr($card['data']['revenue'])"
                    icon="banknotes"
                    :accent="$card['accent']">
                    <div class="flex flex-wrap items-center justify-between gap-2 tabular-nums">
                        <span class="text-rose-600 font-medium">{{ $card['label_exp'] }}: {{ \App\Support\Currency::idr($card['data']['expenses']) }}</span>
                        <x-badge :variant="$card['data']['profit'] >= 0 ? 'success' : 'danger'" size="sm">
                            {{ $card['label_prof'] }}: {{ \App\Support\Currency::idr($card['data']['profit']) }}
                        </x-badge>
                    </div>
                </x-stat-card>
            @endforeach
        </div>
    @else
        @can('transactions.view')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <x-stat-card
                    :label="__('app.today_transactions')"
                    :value="number_format($todayTransactions)"
                    icon="receipt-percent"
                    accent="brand">
                    <a href="{{ route('pos.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __('app.pos') }}</a>
                </x-stat-card>
                <x-stat-card
                    :label="__('app.active_queue')"
                    :value="number_format($activeQueueCount)"
                    icon="clock"
                    accent="indigo">
                    <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __('app.view_all') }}</a>
                </x-stat-card>
            </div>
        @endcan
    @endcan

    <!-- Sales comparison vs previous period -->
    @can('reports.view')
        <x-card :title="__('sales.comparison')">
            <x-slot:actions>
                <a href="{{ route('sales.index') }}" class="text-sm font-medium text-brand-600 hover:underline">{{ __('sales.view_all') }}</a>
            </x-slot:actions>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 tabular-nums">
                @foreach(['day', 'week', 'month'] as $key)
                    @php $c = $salesComparisons[$key]; @endphp
                    <div>
                        <div class="text-xs text-slate-500">{{ __('sales.'.$key) }}</div>
                        <div class="text-lg font-bold text-slate-900">{{ \App\Support\Currency::idr($c['current']) }}</div>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <span>{{ __('sales.previous') }}: {{ \App\Support\Currency::idr($c['previous']) }}</span>
                            @include('sales._trend', ['trend' => $c['trend'], 'percent' => $c['percent']])
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        @include('sales._daily_delta_chart', [
            'chartId' => 'dashboardDailyDeltaChart',
            'dailyRows' => $dailyDeltaRows,
            'movement' => $dailyDeltaMovement,
            'downloadExcelUrl' => auth()->user()?->hasAnyRole(['owner', 'manager'])
                ? route('reports.export-excel', ['type' => 'daily_income', 'start_date' => now()->subDays(13)->toDateString(), 'end_date' => now()->toDateString()])
                : null,
            'downloadPdfUrl' => auth()->user()?->hasAnyRole(['owner', 'manager'])
                ? route('reports.export-pdf', ['type' => 'daily_income', 'start_date' => now()->subDays(13)->toDateString(), 'end_date' => now()->toDateString()])
                : null,
        ])
    @endcan

    <!-- Unpaid Completed Receivables Alert -->
    @can('transactions.view')
        @if(($unpaidCompletedCount ?? 0) > 0)
            <x-alert variant="warning" :title="__('app.unpaid_completed_title')">
                {{ __('app.unpaid_completed_count', ['count' => $unpaidCompletedCount]) }} ·
                <span class="font-bold tabular-nums">{{ \App\Support\Currency::idr($unpaidCompletedAmount) }}</span>
                — {{ __('app.unpaid_completed_hint') }}

                <x-slot:actions>
                    <x-button :href="route('transactions.index', ['wash_status' => 'completed', 'payment_status' => 'unpaid'])" variant="warning" size="sm">
                        {{ __('app.view_all') }}
                    </x-button>
                </x-slot:actions>
            </x-alert>
        @endif
    @endcan

    <!-- 30-Day Chart & Top Services -->
    @can('reports.view')
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <x-card :title="__('app.chart_30_days')" class="lg:col-span-2">
                <div class="h-64">
                    <canvas id="carwash30DayChart"></canvas>
                </div>
            </x-card>

            <x-card :title="__('app.top_services')">
                @if($stats['top_services']->isEmpty())
                    <x-empty-state icon="sparkles" :title="__('app.no_data')" />
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach($stats['top_services'] as $svc)
                            <li class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-medium text-slate-800 truncate">{{ $svc->service_name }}</div>
                                    <div class="text-xs text-slate-500 tabular-nums">{{ $svc->qty_sold }}x</div>
                                </div>
                                <span class="font-semibold text-brand-700 tabular-nums shrink-0">{{ \App\Support\Currency::idr($svc->revenue) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>
    @endcan

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Low Stock Alerts -->
        @can('inventory.view')
            <x-card :title="__('app.low_stock_alerts')">
                <x-slot:actions>
                    <a href="{{ route('inventory-items.index') }}" class="min-h-[44px] lg:min-h-0 inline-flex items-center px-2 lg:px-0 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline">{{ __('app.view_all') }}</a>
                </x-slot:actions>

                @if($lowStockItems->isEmpty())
                    <x-empty-state icon="cube" :title="__('app.no_data')" />
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach($lowStockItems as $item)
                            <li class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-image-thumb :src="$item->image_url" :alt="$item->name" size="h-9 w-9" />
                                    <div class="min-w-0">
                                        <div class="font-medium text-slate-800 truncate">{{ $item->name }}</div>
                                        <div class="text-xs text-slate-500 font-mono">{{ $item->sku }}</div>
                                    </div>
                                </div>
                                <x-badge variant="danger" dot class="tabular-nums shrink-0">
                                    {{ $item->current_stock }} / {{ $item->min_stock }} {{ $item->unit }}
                                </x-badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        @endcan

        <!-- Pending Price Requests -->
        @can('services.manage')
            <x-card :title="__('app.pending_price_requests')">
                <x-slot:actions>
                    <a href="{{ route('price-requests.index') }}" class="min-h-[44px] lg:min-h-0 inline-flex items-center px-2 lg:px-0 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline">{{ __('app.view_all') }}</a>
                </x-slot:actions>

                @if($pendingPriceRequests->isEmpty())
                    <x-empty-state icon="check-badge" :title="__('app.no_data')" />
                @else
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach($pendingPriceRequests as $req)
                            <li class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-medium text-slate-800 truncate">{{ $req->service?->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $req->requester?->name }}</div>
                                </div>
                                <div class="text-right tabular-nums shrink-0">
                                    <div class="text-xs text-slate-500 line-through">{{ \App\Support\Currency::idr($req->current_price) }}</div>
                                    <div class="font-semibold text-amber-600">{{ \App\Support\Currency::idr($req->proposed_price) }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        @endcan
    </div>
</div>

@can('reports.view')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const ctx = document.getElementById('carwash30DayChart');
    if (!ctx) return;

    const ChartCtor = window.Chart || (typeof window.loadChart === 'function' ? await window.loadChart() : null);
    if (!ChartCtor) return;

    const rows = @json($stats['chart_30_days']);
    new ChartCtor(ctx, {
        type: 'line',
        data: {
            labels: rows.map(r => r.date),
            datasets: [
                {
                    label: @json(__('app.today_revenue')),
                    data: rows.map(r => r.net_revenue),
                    borderColor: '#0284c7',
                    backgroundColor: 'rgba(2, 132, 199, 0.08)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    tension: 0.35,
                    fill: true,
                },
                {
                    label: @json(__('app.today_expenses')),
                    data: rows.map(r => r.expenses),
                    borderColor: '#e11d48',
                    backgroundColor: 'rgba(225, 29, 72, 0.06)',
                    borderWidth: 2,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                    tension: 0.35,
                    fill: true,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                x: {
                    grid: {
                        display: false,
                    },
                    ticks: {
                        color: '#64748b',
                        font: { size: 11 },
                    }
                },
                y: {
                    grid: {
                        color: '#f1f5f9',
                    },
                    border: {
                        display: false,
                    },
                    title: {
                        display: true,
                        text: @json(__('app.chart_y_axis_label')),
                        color: '#64748b',
                        font: { size: 11, weight: '600' },
                    },
                    ticks: {
                        color: '#64748b',
                        font: { size: 11 },
                        callback: (value) => {
                            const num = Number(value) || 0;
                            const isId = @json(app()->getLocale() === 'id');
                            if (Math.abs(num) >= 1000000) {
                                const m = (num / 1000000).toLocaleString(isId ? 'id-ID' : 'en-US', { maximumFractionDigits: 1 });
                                return isId ? `${m} jt` : `${m}M`;
                            }
                            if (Math.abs(num) >= 1000) {
                                const k = (num / 1000).toLocaleString(isId ? 'id-ID' : 'en-US', { maximumFractionDigits: 0 });
                                return isId ? `${k} rb` : `${k}K`;
                            }
                            return window.formatRupiah ? window.formatRupiah(num) : ('Rp ' + num);
                        },
                    }
                }
            },
            plugins: {
                legend: {
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        color: '#334155',
                        font: { size: 12, weight: '500' },
                    }
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${window.formatRupiah ? window.formatRupiah(context.parsed.y) : ('Rp ' + new Intl.NumberFormat('id-ID').format(context.parsed.y))}`,
                    }
                }
            }
        }
    });
});
</script>
@endcan
@endsection
