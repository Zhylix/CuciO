@php
    $chartId = $chartId ?? 'reportsCustomerArrivalChart';
    $compact = $compact ?? false;
    $arrivalRows = collect($customerArrivals['rows'] ?? [])->values();
    $arrivalSummary = $customerArrivals['summary'] ?? [];
    $dateFormat = app()->getLocale() === 'id' ? 'd/m' : 'm-d';
    $fullDateFormat = app()->getLocale() === 'id' ? 'd/m/Y' : 'Y-m-d';

    $peakDay = $arrivalSummary['peak_day'] ?? null;
    $latestDay = $arrivalSummary['latest_day'] ?? null;

    $jsRows = $arrivalRows->map(fn (array $r) => [
        'date' => $r['date'],
        'short_date' => \Carbon\Carbon::parse((string) $r['date'])->format($dateFormat),
        'full_date' => \Carbon\Carbon::parse((string) $r['date'])->format($fullDateFormat),
        'customers' => (int) $r['customers'],
        'previous_customers' => (int) $r['previous_customers'],
        'diff' => (int) $r['diff'],
        'dod_percent' => (float) $r['dod_percent'],
        'is_from_zero' => (bool) $r['is_from_zero'],
        'share_percent' => (float) $r['share_percent'],
        'trend' => $r['trend'],
    ])->all();
@endphp

<x-card :title="__('reports.analytics.arrival_title')" :subtitle="__('reports.analytics.arrival_subtitle')">
    <div class="space-y-4">
        <!-- Customer Arrival KPI Strip -->
        <div class="grid grid-cols-2 {{ $compact ? 'sm:grid-cols-2' : 'lg:grid-cols-4' }} gap-3 text-xs tabular-nums">
            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                <div class="text-slate-500 font-medium">{{ __('reports.analytics.total_customers') }}</div>
                <div class="mt-1 text-base font-bold text-slate-900">
                    {{ number_format((int) ($arrivalSummary['total_customers'] ?? 0), 0, ',', '.') }}
                    <span class="text-xs font-normal text-slate-500">{{ __('reports.analytics.customers_unit') }}</span>
                </div>
            </div>

            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                <div class="text-slate-500 font-medium">{{ __('reports.analytics.avg_customers_day') }}</div>
                <div class="mt-1 text-base font-bold text-slate-900">
                    {{ $arrivalSummary['avg_per_day'] ?? 0 }}
                    <span class="text-xs font-normal text-slate-500">{{ __('reports.analytics.customers_unit') }}</span>
                </div>
            </div>

            @if(!$compact)
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                    <div class="text-slate-500 font-medium">{{ __('reports.analytics.peak_day') }}</div>
                    @if($peakDay && ($peakDay['customers'] ?? 0) > 0)
                        <div class="mt-1 text-base font-bold text-brand-700">
                            {{ $peakDay['customers'] }} {{ __('reports.analytics.customers_unit') }}
                            <span class="text-xs font-semibold text-brand-600">({{ $peakDay['share_percent'] }}%)</span>
                        </div>
                        <div class="text-slate-400">{{ \Carbon\Carbon::parse((string) $peakDay['date'])->format($fullDateFormat) }}</div>
                    @else
                        <div class="mt-1 text-base font-bold text-slate-400">-</div>
                    @endif
                </div>

                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                    <div class="text-slate-500 font-medium">{{ __('reports.analytics.latest_day_trend') }}</div>
                    @if($latestDay)
                        @php
                            $lPct = (float) ($latestDay['dod_percent'] ?? 0);
                            $lColor = $lPct > 0 ? 'text-emerald-700' : ($lPct < 0 ? 'text-rose-700' : 'text-slate-600');
                        @endphp
                        <div class="mt-1 text-base font-bold {{ $lColor }}">
                            {{ $lPct > 0 ? '+' : '' }}{{ $lPct }}%
                            <span class="text-xs font-normal text-slate-500">({{ $latestDay['customers'] }} vs {{ $latestDay['previous_customers'] }})</span>
                        </div>
                        <div class="text-slate-400">{{ \Carbon\Carbon::parse((string) $latestDay['date'])->format($fullDateFormat) }}</div>
                    @else
                        <div class="mt-1 text-base font-bold text-slate-400">-</div>
                    @endif
                </div>
            @endif
        </div>

        <!-- Mode Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs" data-arrival-mode-group="{{ $chartId }}">
                <button type="button"
                        data-arrival-mode="dod"
                        class="px-3 py-1.5 rounded-md font-semibold bg-white text-slate-900 shadow-xs transition cursor-pointer">
                    {{ __('reports.analytics.mode_dod_pct') }}
                </button>
                <button type="button"
                        data-arrival-mode="share"
                        class="px-3 py-1.5 rounded-md font-medium text-slate-600 hover:text-slate-900 transition cursor-pointer">
                    {{ __('reports.analytics.mode_share_pct') }}
                </button>
            </div>
        </div>

        <!-- Bar Chart Canvas -->
        <div class="{{ $compact ? 'h-64' : 'h-72' }}">
            <canvas id="{{ $chartId }}"></canvas>
        </div>
    </div>
</x-card>

<script>
document.addEventListener('DOMContentLoaded', async () => {
    const canvas = document.getElementById(@json($chartId));
    if (!canvas) return;

    const ChartCtor = window.Chart || (typeof window.loadChart === 'function' ? await window.loadChart() : null);
    if (!ChartCtor) return;

    const rows = @json($jsRows);
    const labels = {
        dodIncrease: @json(__('reports.analytics.dod_increase')),
        dodDecrease: @json(__('reports.analytics.dod_decrease')),
        shareBar: @json(__('reports.analytics.share_bar_label')),
        yAxis: @json(__('reports.analytics.y_axis_pct')),
        customersUnit: @json(__('reports.analytics.customers_unit')),
        prevDay: @json(__('reports.analytics.prev_day_customers')),
        shareOfPeriod: @json(__('reports.analytics.share_of_period')),
        fromZeroNote: @json(__('reports.analytics.from_zero_note')),
        colCustomers: @json(__('reports.analytics.col_customers')),
    };

    const buildConfig = (mode) => {
        const isDod = mode === 'dod';
        const datasets = isDod
            ? [
                {
                    label: labels.dodIncrease,
                    data: rows.map(r => r.dod_percent > 0 ? r.dod_percent : 0),
                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                    borderColor: '#059669',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 28,
                },
                {
                    label: labels.dodDecrease,
                    data: rows.map(r => r.dod_percent < 0 ? r.dod_percent : 0),
                    backgroundColor: 'rgba(225, 29, 72, 0.85)',
                    borderColor: '#be123c',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 28,
                },
            ]
            : [
                {
                    label: labels.shareBar,
                    data: rows.map(r => r.share_percent),
                    backgroundColor: 'rgba(37, 99, 235, 0.82)',
                    borderColor: '#1d4ed8',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 30,
                },
            ];

        return {
            type: 'bar',
            data: {
                labels: rows.map(r => r.short_date),
                datasets,
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: {
                        stacked: isDod,
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                    y: {
                        stacked: isDod,
                        border: { display: false },
                        grid: {
                            color: (ctx) => (ctx.tick && ctx.tick.value === 0 ? '#475569' : '#f1f5f9'),
                            lineWidth: (ctx) => (ctx.tick && ctx.tick.value === 0 ? 1.5 : 1),
                        },
                        title: { display: true, text: labels.yAxis, color: '#64748b', font: { size: 11, weight: '600' } },
                        ticks: {
                            color: '#64748b',
                            font: { size: 11 },
                            callback: (val) => `${val}%`,
                        },
                    },
                },
                plugins: {
                    legend: {
                        labels: { usePointStyle: true, boxWidth: 8, color: '#334155', font: { size: 12, weight: '500' } },
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title: (items) => rows[items[0]?.dataIndex ?? 0]?.full_date ?? '',
                            label: (ctx) => {
                                const r = rows[ctx.dataIndex];
                                if (!r) return '';
                                if (isDod) {
                                    if (ctx.datasetIndex !== 0) return null;
                                    const sign = r.dod_percent > 0 ? '+' : '';
                                    return `${sign}${r.dod_percent}% (${r.diff > 0 ? '+' : ''}${r.diff} ${labels.customersUnit})`;
                                }
                                return `${labels.shareBar}: ${r.share_percent}%`;
                            },
                            afterBody: (items) => {
                                const r = rows[items[0]?.dataIndex ?? 0];
                                if (!r) return [];
                                const lines = [
                                    `${labels.colCustomers}: ${r.customers} ${labels.customersUnit}`,
                                    `${labels.prevDay}: ${r.previous_customers} ${labels.customersUnit}`,
                                    `${labels.shareOfPeriod}: ${r.share_percent}%`,
                                ];
                                if (isDod && r.is_from_zero) {
                                    lines.push(`(${labels.fromZeroNote})`);
                                }
                                return lines;
                            },
                        },
                    },
                },
            },
        };
    };

    let chartInstance = new ChartCtor(canvas, buildConfig('dod'));

    const group = document.querySelector(`[data-arrival-mode-group="${@json($chartId)}"]`);
    if (group) {
        const buttons = group.querySelectorAll('button[data-arrival-mode]');
        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-arrival-mode') || 'dod';
                buttons.forEach((b) => {
                    const active = b === btn;
                    b.classList.toggle('bg-white', active);
                    b.classList.toggle('text-slate-900', active);
                    b.classList.toggle('font-semibold', active);
                    b.classList.toggle('shadow-xs', active);
                    b.classList.toggle('text-slate-600', !active);
                    b.classList.toggle('font-medium', !active);
                });
                chartInstance.destroy();
                chartInstance = new ChartCtor(canvas, buildConfig(mode));
            });
        });
    }
});
</script>
