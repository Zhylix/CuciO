@extends('layouts.app')

@section('title', __('reports.title'))

@section('content')
<div class="space-y-6">
    <x-card>
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900 tracking-tight">{{ $dataset['title'] }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('reports.subtitle') }}</p>
            </div>

            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-end gap-3 w-full lg:w-auto print:hidden">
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
                    <x-button :href="route('reports.export-excel', ['type' => $type, 'start_date' => $summary['start_date'], 'end_date' => $summary['end_date'], 'washer_id' => $washerId, 'report_lang' => $reportLang ?? app()->getLocale()])" variant="success" class="w-full sm:w-auto" data-report-export-link="reports-main">
                        <x-icon name="arrow-down-tray" class="w-4 h-4" />
                        <span>{{ __('reports.export_excel') }}</span>
                    </x-button>
                    <x-button :href="route('reports.export-pdf', ['type' => $type, 'start_date' => $summary['start_date'], 'end_date' => $summary['end_date'], 'washer_id' => $washerId, 'report_lang' => $reportLang ?? app()->getLocale()])" variant="danger" class="w-full sm:w-auto" data-report-export-link="reports-main">
                        <x-icon name="arrow-down-tray" class="w-4 h-4" />
                        <span>{{ __('reports.export_pdf') }}</span>
                    </x-button>
                </div>
            </form>
        </div>
    </x-card>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <x-stat-card :label="__('reports.metrics.net_revenue')" :value="\App\Support\Currency::idr($summary['net_revenue'])" icon="banknotes" accent="brand" />
        <x-stat-card :label="__('reports.metrics.total_expenses')" :value="\App\Support\Currency::idr($summary['total_expenses'])" icon="arrow-up-tray" accent="rose" />
        <x-stat-card :label="__('reports.metrics.washer_commissions')" :value="\App\Support\Currency::idr($summary['washer_commissions'])" icon="user-group" accent="amber" />
        <x-stat-card :label="__('reports.metrics.net_profit')" :value="\App\Support\Currency::idr($summary['net_profit'])" icon="chart-bar" :accent="$summary['net_profit'] >= 0 ? 'emerald' : 'rose'" />
        <x-stat-card :label="__('reports.metrics.receivables')" :value="\App\Support\Currency::idr($summary['unpaid_completed_amount'] ?? 0)" icon="exclamation-triangle" accent="amber" :hint="__('reports.not_in_net_revenue', ['count' => $summary['unpaid_completed_count'] ?? 0])" />
    </div>

    @if($type === 'daily_income' && !empty($dailyDeltaRows))
        @include('sales._daily_delta_chart', [
            'chartId' => 'reportsDailyDeltaChart',
            'dailyRows' => $dailyDeltaRows,
            'movement' => $dailyDeltaMovement,
        ])
    @endif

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
