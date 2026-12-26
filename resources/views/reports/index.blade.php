@extends('layouts.app')

@section('title', __('reports.title'))

@section('content')
@php
    $reportMode = $reportMode ?? 'detailed';
    $isSimple = $reportMode === 'simple';
    $baseQuery = [
        'type' => $type,
        'start_date' => $summary['start_date'],
        'end_date' => $summary['end_date'],
        'washer_id' => $washerId,
        'report_lang' => $reportLang ?? app()->getLocale(),
    ];
    $incomeData = $incomeVsExpense['income'] ?? [];
    $expenseData = $incomeVsExpense['expenses'] ?? [];
    $comparison = $incomeVsExpense['comparison'] ?? [];
    $netResult = (int) ($comparison['net_result'] ?? $summary['net_profit']);
    $isProfit = $netResult >= 0;
@endphp

<div class="space-y-6">
    <!-- Top Filter & Mode Header -->
    <x-card>
        <div class="flex flex-col gap-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 tracking-tight">{{ $dataset['title'] }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $isSimple ? __('reports.mode_simple_desc') : __('reports.mode_detailed_desc') }}
                    </p>
                </div>

                <!-- Detailed vs Simple Mode Switcher -->
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100/80 p-1 text-xs self-start lg:self-auto print:hidden">
                    <a href="{{ route('reports.index', array_merge($baseQuery, ['report_mode' => 'detailed'])) }}"
                       class="px-3.5 py-1.5 rounded-lg transition {{ !$isSimple ? 'bg-white text-slate-900 font-semibold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                        {{ __('reports.mode_detailed') }}
                    </a>
                    <a href="{{ route('reports.index', array_merge($baseQuery, ['report_mode' => 'simple'])) }}"
                       class="px-3.5 py-1.5 rounded-lg transition {{ $isSimple ? 'bg-white text-slate-900 font-semibold shadow-xs' : 'text-slate-600 hover:text-slate-900 font-medium' }}">
                        {{ __('reports.mode_simple') }}
                    </a>
                </div>
            </div>

            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-end gap-3 w-full print:hidden">
                <input type="hidden" name="report_mode" value="{{ $reportMode }}" />

                <x-select name="type" :label="__('reports.report_type')">
                    @foreach($reportTypes as $key => $label)
                        <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                    @endforeach
                </x-select>

                @if($type === 'washer_commissions')
                    <x-select name="washer_id" :label="__('reports.washer')">
                        <option value="">{{ __('reports.all_washers') }}</option>
                        @foreach($washers as $washer)
                            <option value="{{ $washer->id }}" @selected(($washerId ?? null) == $washer->id)>{{ $washer->name }}</option>
                        @endforeach
                    </x-select>
                @endif

                <x-input type="date" name="start_date" :label="__('reports.start_date')" :value="$summary['start_date']" />
                <x-input type="date" name="end_date" :label="__('reports.end_date')" :value="$summary['end_date']" />

                <x-select name="report_lang" :label="__('reports.report_language')" data-report-lang-picker="reports-main">
                    <option value="id" @selected(($reportLang ?? app()->getLocale()) === 'id')>{{ __('reports.lang_id') }}</option>
                    <option value="en" @selected(($reportLang ?? app()->getLocale()) === 'en')>{{ __('reports.lang_en') }}</option>
                    <option value="bilingual" @selected(($reportLang ?? '') === 'bilingual')>{{ __('reports.lang_bilingual') }}</option>
                </x-select>

                <div class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2 sm:col-span-2 lg:col-span-1">
                    <x-button type="submit" variant="dark" class="w-full sm:w-auto">{{ __('reports.filter') }}</x-button>
                    <x-button :href="route('reports.export-excel', array_merge($baseQuery, ['report_mode' => $reportMode]))" variant="success" class="w-full sm:w-auto" data-report-export-link="reports-main">
                        <x-icon name="arrow-down-tray" class="w-4 h-4" />
                        <span>{{ __('reports.export_excel') }}</span>
                    </x-button>
                    <x-button :href="route('reports.export-pdf', array_merge($baseQuery, ['report_mode' => $reportMode]))" variant="danger" class="w-full sm:w-auto" data-report-export-link="reports-main">
                        <x-icon name="arrow-down-tray" class="w-4 h-4" />
                        <span>{{ __('reports.export_pdf') }}</span>
                    </x-button>
                </div>
            </form>
        </div>
    </x-card>

    @if($isSimple)
        <!-- ==================== SIMPLE / SUMMARY MODE ==================== -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-stat-card
                :label="__('reports.analytics.total_income')"
                :value="\App\Support\Currency::idr($incomeData['net_revenue'] ?? 0)"
                icon="banknotes"
                accent="emerald"
                :hint="__('reports.executive.paid_tx_short', ['count' => $incomeData['paid_transactions'] ?? 0])"
            />
            <x-stat-card
                :label="__('reports.analytics.total_outflow')"
                :value="\App\Support\Currency::idr($expenseData['total_outflow'] ?? 0)"
                icon="arrow-up-tray"
                accent="rose"
                :hint="__('reports.analytics.operational_expenses') . ': ' . \App\Support\Currency::idr($expenseData['operational_expenses'] ?? 0) . ' · ' . __('reports.analytics.washer_commissions') . ': ' . \App\Support\Currency::idr($expenseData['washer_commissions'] ?? 0)"
            />
            <x-stat-card
                :label="__('reports.analytics.net_result_label')"
                :value="($netResult > 0 ? '+' : '') . \App\Support\Currency::idr($netResult)"
                icon="chart-bar"
                :accent="$isProfit ? 'emerald' : 'rose'"
                :hint="($comparison['status'] === 'profit' ? __('reports.analytics.status_profit') : ($comparison['status'] === 'loss' ? __('reports.analytics.status_loss') : __('reports.analytics.status_breakeven'))) . ' (' . ($comparison['profit_margin_pct'] ?? 0) . '%)'"
            />
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            @include('reports._income_vs_expense_chart', [
                'chartId' => 'reportsSimpleIncomeVsExpenseChart',
                'incomeVsExpense' => $incomeVsExpense,
                'compact' => true,
            ])

            @include('reports._customer_arrival_chart', [
                'chartId' => 'reportsSimpleCustomerArrivalChart',
                'customerArrivals' => $customerArrivals,
                'compact' => true,
            ])
        </div>

        <x-card :title="__('reports.analytics.simple_summary_title')" :subtitle="__('reports.analytics.simple_summary_subtitle')">
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm tabular-nums">
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-2.5 pr-4 font-medium text-slate-700">{{ __('reports.analytics.total_income') }}</td>
                            <td class="py-2.5 text-right font-bold text-emerald-700">{{ \App\Support\Currency::idr($comparison['income'] ?? 0) }}</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 pr-4 text-slate-600">{{ __('reports.analytics.operational_expenses') }}</td>
                            <td class="py-2.5 text-right font-medium text-rose-600">-{{ \App\Support\Currency::idr($comparison['operational_expenses'] ?? 0) }}</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 pr-4 text-slate-600">{{ __('reports.analytics.washer_commissions') }}</td>
                            <td class="py-2.5 text-right font-medium text-amber-700">-{{ \App\Support\Currency::idr($comparison['washer_commissions'] ?? 0) }}</td>
                        </tr>
                        <tr class="bg-slate-50/80">
                            <td class="py-2.5 pr-4 font-semibold text-slate-800">{{ __('reports.analytics.total_outflow') }}</td>
                            <td class="py-2.5 text-right font-bold text-rose-700">-{{ \App\Support\Currency::idr($comparison['total_expense'] ?? 0) }}</td>
                        </tr>
                        <tr class="{{ $isProfit ? 'bg-emerald-50/70' : 'bg-rose-50/70' }}">
                            <td class="py-3 pr-4 font-bold text-slate-900">{{ __('reports.analytics.net_result_label') }}</td>
                            <td class="py-3 text-right text-base font-extrabold {{ $isProfit ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $netResult > 0 ? '+' . \App\Support\Currency::idr($netResult) : \App\Support\Currency::idr($netResult) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </x-card>
    @else
        <!-- ==================== PROFESSIONAL & DETAILED MODE ==================== -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <x-stat-card :label="__('reports.metrics.net_revenue')" :value="\App\Support\Currency::idr($summary['net_revenue'])" icon="banknotes" accent="brand" />
            <x-stat-card :label="__('reports.metrics.total_expenses')" :value="\App\Support\Currency::idr($summary['total_expenses'])" icon="arrow-up-tray" accent="rose" />
            <x-stat-card :label="__('reports.metrics.washer_commissions')" :value="\App\Support\Currency::idr($summary['washer_commissions'])" icon="user-group" accent="amber" />
            <x-stat-card :label="__('reports.metrics.net_profit')" :value="\App\Support\Currency::idr($summary['net_profit'])" icon="chart-bar" :accent="$summary['net_profit'] >= 0 ? 'emerald' : 'rose'" />
            <x-stat-card :label="__('reports.metrics.receivables')" :value="\App\Support\Currency::idr($summary['unpaid_completed_amount'] ?? 0)" icon="exclamation-triangle" accent="amber" :hint="__('reports.not_in_net_revenue', ['count' => $summary['unpaid_completed_count'] ?? 0])" />
        </div>

        <!-- Separate Income & Expense Panels -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Panel A: Separate Income Report -->
            <x-card :title="__('reports.analytics.income_panel_title')" :subtitle="__('reports.analytics.income_panel_subtitle')">
                <x-slot:actions>
                    <x-badge variant="success" size="sm">{{ __('reports.analytics.bar_income') }}</x-badge>
                </x-slot:actions>

                <div class="space-y-4 tabular-nums">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div class="rounded-lg border border-emerald-100 bg-emerald-50/50 p-3">
                            <div class="text-slate-500">{{ __('reports.rows.gross_revenue') }}</div>
                            <div class="mt-1 font-bold text-slate-900">{{ \App\Support\Currency::idr($incomeData['gross_revenue'] ?? 0) }}</div>
                        </div>
                        <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                            <div class="text-slate-500">{{ __('reports.rows.total_discounts') }}</div>
                            <div class="mt-1 font-bold text-amber-700">-{{ \App\Support\Currency::idr($incomeData['total_discount'] ?? 0) }}</div>
                        </div>
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 col-span-2 sm:col-span-1">
                            <div class="text-emerald-700 font-semibold">{{ __('reports.analytics.total_income') }}</div>
                            <div class="mt-1 font-extrabold text-emerald-800">{{ \App\Support\Currency::idr($incomeData['net_revenue'] ?? 0) }}</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-600 px-1">
                        <span>{{ __('reports.executive.paid_tx_short', ['count' => $incomeData['paid_transactions'] ?? 0]) }}</span>
                        <span>{{ __('reports.analytics.avg_ticket') }}: <strong class="text-slate-900">{{ \App\Support\Currency::idr($incomeData['avg_ticket'] ?? 0) }}</strong></span>
                    </div>

                    <!-- Income by Payment Method -->
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">{{ __('reports.analytics.by_payment_method') }}</h4>
                        @forelse($incomeData['by_payment_method'] ?? [] as $pm)
                            <div class="mb-2.5 last:mb-0">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold text-slate-700">{{ $pm['method'] }} <span class="text-slate-400 font-normal">({{ $pm['count'] }} tx)</span></span>
                                    <span class="font-semibold text-slate-900">{{ \App\Support\Currency::idr($pm['amount']) }} <span class="text-emerald-700">({{ $pm['percent'] }}%)</span></span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, max(2, $pm['percent'])) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic">{{ __('reports.analytics.no_income_data') }}</p>
                        @endforelse
                    </div>

                    <!-- Top Revenue Services -->
                    @if(!empty($incomeData['top_services']))
                        <div class="pt-3 border-t border-slate-100">
                            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">{{ __('reports.analytics.top_services') }}</h4>
                            <div class="space-y-1.5 text-xs">
                                @foreach($incomeData['top_services'] as $svc)
                                    <div class="flex items-center justify-between">
                                        <span class="text-slate-700 truncate pr-2">{{ $svc->service_name }} <span class="text-slate-400">({{ (int) $svc->qty_sold }}x)</span></span>
                                        <span class="font-semibold text-slate-900 shrink-0">{{ \App\Support\Currency::idr((int) $svc->revenue) }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </x-card>

            <!-- Panel B: Separate Expense Report -->
            <x-card :title="__('reports.analytics.expense_panel_title')" :subtitle="__('reports.analytics.expense_panel_subtitle')">
                <x-slot:actions>
                    <x-badge variant="danger" size="sm">{{ __('reports.analytics.bar_total_expense') }}</x-badge>
                </x-slot:actions>

                <div class="space-y-4 tabular-nums">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                        <div class="rounded-lg border border-rose-100 bg-rose-50/50 p-3">
                            <div class="text-slate-500">{{ __('reports.analytics.operational_expenses') }}</div>
                            <div class="mt-1 font-bold text-rose-700">{{ \App\Support\Currency::idr($expenseData['operational_expenses'] ?? 0) }}</div>
                        </div>
                        <div class="rounded-lg border border-amber-100 bg-amber-50/50 p-3">
                            <div class="text-slate-500">{{ __('reports.analytics.washer_commissions') }}</div>
                            <div class="mt-1 font-bold text-amber-700">{{ \App\Support\Currency::idr($expenseData['washer_commissions'] ?? 0) }}</div>
                        </div>
                        <div class="rounded-lg border border-rose-200 bg-rose-50 p-3 col-span-2 sm:col-span-1">
                            <div class="text-rose-700 font-semibold">{{ __('reports.analytics.total_outflow') }}</div>
                            <div class="mt-1 font-extrabold text-rose-800">{{ \App\Support\Currency::idr($expenseData['total_outflow'] ?? 0) }}</div>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-600 px-1">
                        <span>{{ __('reports.analytics.expense_items', ['count' => $expenseData['expense_count'] ?? 0]) }}</span>
                        <span>{{ __('reports.analytics.expense_ratio_label') }}: <strong class="text-rose-700">{{ $comparison['expense_ratio_pct'] ?? 0 }}%</strong></span>
                    </div>

                    <!-- Expenses by Category -->
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">{{ __('reports.analytics.by_expense_category') }}</h4>
                        @forelse($expenseData['by_category'] ?? [] as $cat)
                            <div class="mb-2.5 last:mb-0">
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold text-slate-700">{{ $cat['category'] }} <span class="text-slate-400 font-normal">({{ $cat['count'] }}x)</span></span>
                                    <span class="font-semibold text-slate-900">{{ \App\Support\Currency::idr($cat['amount']) }} <span class="text-rose-700">({{ $cat['percent'] }}%)</span></span>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-rose-500" style="width: {{ min(100, max(2, $cat['percent'])) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic">{{ __('reports.analytics.no_expense_data') }}</p>
                        @endforelse
                    </div>
                </div>
            </x-card>
        </div>

        <!-- Bar Chart 1: Income vs Expenses Comparison & Net Profit / Loss -->
        @include('reports._income_vs_expense_chart', [
            'chartId' => 'reportsIncomeVsExpenseChart',
            'incomeVsExpense' => $incomeVsExpense,
            'compact' => false,
        ])

        <!-- Bar Chart 2: Daily Customer Arrival Percentage -->
        @include('reports._customer_arrival_chart', [
            'chartId' => 'reportsCustomerArrivalChart',
            'customerArrivals' => $customerArrivals,
            'compact' => false,
        ])

        <!-- Bar Chart 3: Daily Income Delta (preserved for daily_income report type) -->
        @if($type === 'daily_income' && !empty($dailyDeltaRows))
            @include('sales._daily_delta_chart', [
                'chartId' => 'reportsDailyDeltaChart',
                'dailyRows' => $dailyDeltaRows,
                'movement' => $dailyDeltaMovement,
            ])
        @endif

        <!-- Detailed Dataset Table -->
        <x-table>
            <thead>
                <tr>
                    @foreach($dataset['headers'] as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="tabular-nums">
                @forelse($dataset['rows'] as $row)
                    <tr class="{{ $loop->last && $type === 'washer_commissions' ? 'font-bold bg-slate-50' : '' }}">
                        @foreach($row as $cell)
                            <td class="py-2 pr-4">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($dataset['headers']) }}">
                            <x-empty-state icon="chart-bar" :title="__('reports.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const picker = document.querySelector('[data-report-lang-picker="reports-main"]');
    if (!picker) return;
    picker.addEventListener('change', () => {
        document.querySelectorAll('[data-report-export-link="reports-main"]').forEach((link) => {
            const url = new URL(link.href, window.location.origin);
            url.searchParams.set('report_lang', picker.value);
            link.href = url.toString();
        });
    });
});
</script>
@endsection
