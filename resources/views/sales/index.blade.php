@extends('layouts.app')

@section('title', __('sales.title'))

@section('content')
<div class="space-y-6">
    <x-card>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900 tracking-tight">{{ __('sales.title') }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('sales.subtitle') }}</p>
            </div>
            @if(auth()->user()?->hasAnyRole(['owner', 'manager']))
                @php
                    $exportType = $period === 'monthly' ? 'monthly_income' : 'daily_income';
                    $exportStart = $period === 'monthly'
                        ? now()->subMonths(11)->startOfMonth()->toDateString()
                        : now()->subDays(29)->toDateString();
                    $exportEnd = now()->toDateString();
                @endphp
                <div class="flex flex-wrap items-center gap-2 print:hidden">
                    <select aria-label="{{ __('reports.report_language') }}"
                            data-report-lang-picker="sales-main"
                            class="min-h-[44px] lg:min-h-0 text-xs rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-medium text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 cursor-pointer">
                        <option value="id" @selected(app()->getLocale() === 'id')>{{ __('reports.lang_id') }}</option>
                        <option value="en" @selected(app()->getLocale() === 'en')>{{ __('reports.lang_en') }}</option>
                        <option value="bilingual">{{ __('reports.lang_bilingual') }}</option>
                    </select>
                    <x-button :href="route('reports.export-excel', ['type' => $exportType, 'start_date' => $exportStart, 'end_date' => $exportEnd, 'report_lang' => app()->getLocale()])" variant="success" size="sm" data-report-export-link="sales-main">
                        <x-icon name="arrow-down-tray" class="w-4 h-4" />
                        <span>{{ __('sales.download_boss_excel') }}</span>
                    </x-button>
                    <x-button :href="route('reports.export-pdf', ['type' => $exportType, 'start_date' => $exportStart, 'end_date' => $exportEnd, 'report_lang' => app()->getLocale()])" variant="danger" size="sm" data-report-export-link="sales-main">
                        <x-icon name="arrow-down-tray" class="w-4 h-4" />
                        <span>{{ __('sales.download_boss_pdf') }}</span>
                    </x-button>
                </div>
            @endif
        </div>
    </x-card>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach(['day', 'week', 'month'] as $key)
            @php $c = $comparisons[$key]; @endphp
            <x-stat-card :label="__('sales.'.$key)" :value="\App\Support\Currency::idr($c['current'])" icon="chart-bar" :accent="$c['trend'] === 'down' ? 'rose' : 'emerald'">
                <div class="flex flex-wrap items-center justify-between gap-2 tabular-nums">
                    <span class="text-slate-500">{{ __('sales.previous') }}: {{ \App\Support\Currency::idr($c['previous']) }}</span>
                    @include('sales._trend', ['trend' => $c['trend'], 'percent' => $c['percent']])
                </div>
                <div class="text-xs text-slate-500 mt-1 tabular-nums">{{ __('sales.difference') }}: {{ $c['difference'] > 0 ? '+' : '' }}{{ \App\Support\Currency::idr($c['difference']) }}</div>
            </x-stat-card>
        @endforeach
    </div>

    @include('sales._daily_delta_chart', [
        'chartId' => 'salesDailyDeltaChart',
        'dailyRows' => $dailyChartRows,
        'movement' => $dailyMovement,
    ])

    <div class="flex gap-2">
        @foreach(['daily', 'weekly', 'monthly'] as $p)
            <x-button :href="route('sales.index', ['period' => $p])" :variant="$period === $p ? 'dark' : 'secondary'" size="sm">{{ __('sales.'.$p) }}</x-button>
        @endforeach
    </div>

    <x-table>
        <thead>
            <tr>
                <th>{{ __('sales.period') }}</th>
                <th>{{ __('sales.transactions') }}</th>
                <th>{{ __('sales.total') }}</th>
                <th>{{ __('sales.difference') }}</th>
                <th>{{ __('sales.status') }}</th>
            </tr>
        </thead>
        <tbody class="tabular-nums">
            @forelse($rows as $row)
                <tr>
                    <td class="py-2 pr-4">{{ $row['label'] }}</td>
                    <td class="py-2 pr-4">{{ $row['transactions'] }}</td>
                    <td class="py-2 pr-4 font-semibold">{{ \App\Support\Currency::idr($row['total']) }}</td>
                    <td class="py-2 pr-4">{{ $row['difference'] > 0 ? '+' : '' }}{{ \App\Support\Currency::idr($row['difference']) }}</td>
                    <td class="py-2 pr-4">@include('sales._trend', ['trend' => $row['trend'], 'percent' => $row['percent']])</td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty-state icon="chart-bar" :title="__('sales.no_data')" /></td></tr>
            @endforelse
            @if($rows->isNotEmpty())
                <tr class="font-bold bg-slate-50">
                    <td class="py-2 pr-4">{{ __('sales.grand_total') }}</td>
                    <td class="py-2 pr-4">{{ $rows->sum('transactions') }}</td>
                    <td class="py-2 pr-4">{{ \App\Support\Currency::idr($rows->sum('total')) }}</td>
                    <td colspan="2"></td>
                </tr>
            @endif
        </tbody>
    </x-table>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const picker = document.querySelector('[data-report-lang-picker="sales-main"]');
    if (!picker) return;
    picker.addEventListener('change', () => {
        document.querySelectorAll('[data-report-export-link="sales-main"]').forEach((link) => {
            const url = new URL(link.href, window.location.origin);
            url.searchParams.set('report_lang', picker.value);
            link.href = url.toString();
        });
    });
});
</script>
@endsection
