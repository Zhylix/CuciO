@php
    $chartId = $chartId ?? 'dailyIncomeDeltaBarChart';
    $chartRows = collect($dailyRows ?? [])->values();
    $dateFormat = app()->getLocale() === 'id' ? 'd/m' : 'm-d';
    $fullDateFormat = app()->getLocale() === 'id' ? 'd/m/Y' : 'Y-m-d';
    $latestDay = $movement['latest_day'] ?? null;
    $yesterdayDay = $movement['yesterday_day'] ?? null;

    $jsRows = $chartRows->map(fn (array $r) => [
        'key' => $r['key'],
        'short_date' => \Carbon\Carbon::parse((string) $r['key'])->format($dateFormat),
        'full_date' => \Carbon\Carbon::parse((string) $r['key'])->format($fullDateFormat),
        'total' => (int) $r['total'],
        'transactions' => (int) $r['transactions'],
        'previous' => (int) $r['previous'],
        'previous_count' => (int) ($r['previous_count'] ?? 0),
        'difference' => (int) $r['difference'],
        'percent' => $r['percent'],
        'trend' => $r['trend'],
    ])->all();
@endphp

<x-card :title="__('sales.daily_delta_chart_title')" :subtitle="__('sales.daily_delta_chart_subtitle')">
    @if(!empty($downloadPdfUrl) || !empty($downloadExcelUrl))
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <select aria-label="{{ __('reports.report_language') }}"
                        data-report-lang-picker="{{ $chartId }}"
                        class="min-h-[44px] lg:min-h-0 text-xs rounded-lg border border-slate-300 bg-white px-2 py-1 font-medium text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 cursor-pointer">
                    <option value="id" @selected(app()->getLocale() === 'id')>{{ __('reports.lang_id') }}</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>{{ __('reports.lang_en') }}</option>
                    <option value="bilingual">{{ __('reports.lang_bilingual') }}</option>
                </select>
                @if(!empty($downloadExcelUrl))
                    <x-button :href="$downloadExcelUrl" variant="success" size="xs" data-report-export-link="{{ $chartId }}">
                        <x-icon name="arrow-down-tray" class="w-3.5 h-3.5" />
                        <span>{{ __('sales.download_boss_excel') }}</span>
                    </x-button>
                @endif
                @if(!empty($downloadPdfUrl))
                    <x-button :href="$downloadPdfUrl" variant="danger" size="xs" data-report-export-link="{{ $chartId }}">
                        <x-icon name="arrow-down-tray" class="w-3.5 h-3.5" />
                        <span>{{ __('sales.download_boss_pdf') }}</span>
                    </x-button>
                @endif
            </div>
        </x-slot:actions>
    @endif

    <div class="space-y-4">
        <!-- Quick Comparison & Period Recap Strip -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs tabular-nums">
            @if($yesterdayDay)
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                    <div class="text-slate-500 font-medium">
                        {{ __('sales.yesterday_vs_prev') }}
                        <span class="text-slate-400">({{ \Carbon\Carbon::parse((string) $yesterdayDay['key'])->format($fullDateFormat) }})</span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-bold text-slate-900">{{ \App\Support\Currency::idr($yesterdayDay['total']) }}</span>
                        @include('sales._trend', ['trend' => $yesterdayDay['trend'], 'percent' => $yesterdayDay['percent']])
                    </div>
                    <div class="mt-1 text-slate-500">
                        {{ __('sales.previous') }}: {{ \App\Support\Currency::idr($yesterdayDay['previous']) }}
                        · <span class="{{ $yesterdayDay['difference'] > 0 ? 'text-emerald-700 font-semibold' : ($yesterdayDay['difference'] < 0 ? 'text-rose-600 font-semibold' : 'text-slate-600') }}">
                            {{ $yesterdayDay['difference'] > 0 ? '+' . \App\Support\Currency::idr($yesterdayDay['difference']) : \App\Support\Currency::idr($yesterdayDay['difference']) }}
                        </span>
                    </div>
                </div>
            @endif

            @if($latestDay)
                <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3">
                    <div class="text-slate-500 font-medium">
                        {{ __('sales.today_vs_yesterday') }}
                        <span class="text-slate-400">({{ \Carbon\Carbon::parse((string) $latestDay['key'])->format($fullDateFormat) }})</span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-sm font-bold text-slate-900">{{ \App\Support\Currency::idr($latestDay['total']) }}</span>
                        @include('sales._trend', ['trend' => $latestDay['trend'], 'percent' => $latestDay['percent']])
                    </div>
                    <div class="mt-1 text-slate-500">
                        {{ __('sales.previous') }}: {{ \App\Support\Currency::idr($latestDay['previous']) }}
                        · <span class="{{ $latestDay['difference'] > 0 ? 'text-emerald-700 font-semibold' : ($latestDay['difference'] < 0 ? 'text-rose-600 font-semibold' : 'text-slate-600') }}">
                            {{ $latestDay['difference'] > 0 ? '+' . \App\Support\Currency::idr($latestDay['difference']) : \App\Support\Currency::idr($latestDay['difference']) }}
                        </span>
                    </div>
                </div>
            @endif

            <div class="rounded-lg border border-slate-200/80 bg-slate-50/70 p-3 flex flex-col justify-between">
                <div class="text-slate-500 font-medium">{{ __('reports.executive.period_trend_recap') }}</div>
                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                    <x-badge variant="success" size="sm">▲ {{ __('sales.days_up_count', ['count' => $movement['up_days'] ?? 0]) }}</x-badge>
                    <x-badge variant="danger" size="sm">▼ {{ __('sales.days_down_count', ['count' => $movement['down_days'] ?? 0]) }}</x-badge>
                    <x-badge variant="neutral" size="sm">= {{ __('sales.days_same_count', ['count' => $movement['same_days'] ?? 0]) }}</x-badge>
                </div>
                <div class="mt-1 text-slate-500">
                    {{ __('reports.executive.avg_daily_income') }}:
                    <span class="font-semibold text-slate-800">{{ \App\Support\Currency::idr($movement['average_daily'] ?? 0) }}</span>
                </div>
            </div>
        </div>

        <!-- Chart Mode Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs" data-chart-mode-group="{{ $chartId }}">
                <button type="button"
                        data-chart-mode="delta"
                        class="px-3 py-1.5 rounded-md font-semibold bg-white text-slate-900 shadow-xs transition cursor-pointer">
                    {{ __('sales.mode_delta') }}
                </button>
                <button type="button"
                        data-chart-mode="compare"
                        class="px-3 py-1.5 rounded-md font-medium text-slate-600 hover:text-slate-900 transition cursor-pointer">
                    {{ __('sales.mode_compare') }}
                </button>
            </div>
        </div>

        <!-- Canvas -->
        <div class="h-72">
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
    const isId = @json(app()->getLocale() === 'id');
    const labels = {
        increase: @json(__('sales.increase_label')),
        decrease: @json(__('sales.decrease_label')),
        dayIncome: @json(__('sales.daily_income_bar')),
        prevIncome: @json(__('sales.yesterday_income_bar')),
        deltaAxis: @json(__('sales.delta_y_axis')),
        incomeAxis: @json(__('sales.income_y_axis')),
        up: @json(__('sales.up')),
        down: @json(__('sales.down')),
        same: @json(__('sales.same')),
        difference: @json(__('sales.difference')),
        txUnit: @json(__('sales.tx_unit')),
    };

    const fmtIdr = (val) => {
        const n = Math.round(Number(val) || 0);
        if (window.formatRupiah) return window.formatRupiah(n);
        const prefix = n < 0 ? '-Rp ' : 'Rp ';
        return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(n));
    };

    const formatCompactTick = (value) => {
        const num = Number(value) || 0;
        const sign = num < 0 ? '-' : '';
        const abs = Math.abs(num);
        if (abs >= 1000000) {
            const m = (abs / 1000000).toLocaleString(isId ? 'id-ID' : 'en-US', { maximumFractionDigits: 1 });
            return sign + (isId ? `${m} jt` : `${m}M`);
        }
        if (abs >= 1000) {
            const k = (abs / 1000).toLocaleString(isId ? 'id-ID' : 'en-US', { maximumFractionDigits: 0 });
            return sign + (isId ? `${k} rb` : `${k}K`);
        }
        return fmtIdr(num);
    };

    const buildConfig = (mode) => {
        const isDelta = mode === 'delta';
        const datasets = isDelta
            ? [
                {
                    label: labels.increase,
                    data: rows.map(r => r.difference > 0 ? r.difference : 0),
                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                    borderColor: '#059669',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 32,
                },
                {
                    label: labels.decrease,
                    data: rows.map(r => r.difference < 0 ? r.difference : 0),
                    backgroundColor: 'rgba(225, 29, 72, 0.85)',
                    borderColor: '#e11d48',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 32,
                },
            ]
            : [
                {
                    label: labels.dayIncome,
                    data: rows.map(r => r.total),
                    backgroundColor: rows.map(r => r.difference > 0
                        ? 'rgba(16, 185, 129, 0.85)'
                        : (r.difference < 0 ? 'rgba(225, 29, 72, 0.85)' : 'rgba(2, 132, 199, 0.8)')),
                    borderColor: rows.map(r => r.difference > 0
                        ? '#059669'
                        : (r.difference < 0 ? '#e11d48' : '#0284c7')),
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 24,
                },
                {
                    label: labels.prevIncome,
                    data: rows.map(r => r.previous),
                    backgroundColor: 'rgba(148, 163, 184, 0.45)',
                    borderColor: '#94a3b8',
                    borderWidth: 1,
                    borderRadius: 4,
                    maxBarThickness: 24,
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
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        stacked: isDelta,
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                    y: {
                        stacked: isDelta,
                        border: { display: false },
                        grid: {
                            color: (ctx) => (ctx.tick && ctx.tick.value === 0 ? '#64748b' : '#f1f5f9'),
                            lineWidth: (ctx) => (ctx.tick && ctx.tick.value === 0 ? 1.5 : 1),
                        },
                        title: {
                            display: true,
                            text: isDelta ? labels.deltaAxis : labels.incomeAxis,
                            color: '#64748b',
                            font: { size: 11, weight: '600' },
                        },
                        ticks: {
                            color: '#64748b',
                            font: { size: 11 },
                            callback: formatCompactTick,
                        },
                    },
                },
                plugins: {
                    legend: {
                        labels: {
                            usePointStyle: true,
                            boxWidth: 8,
                            color: '#334155',
                            font: { size: 12, weight: '500' },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title: (items) => {
                                const idx = items[0]?.dataIndex ?? 0;
                                return rows[idx]?.full_date ?? '';
                            },
                            label: (context) => {
                                if (!isDelta) {
                                    return `${context.dataset.label}: ${fmtIdr(context.parsed.y)}`;
                                }
                                if (context.datasetIndex !== 0) return null;
                                const r = rows[context.dataIndex];
                                if (!r) return '';
                                const sign = r.difference > 0 ? '+' : '';
                                const pct = r.percent !== null ? ` (${r.percent > 0 ? '+' : ''}${r.percent}%)` : '';
                                const status = r.trend === 'up' ? labels.up : (r.trend === 'down' ? labels.down : labels.same);
                                return `${labels.difference}: ${sign}${fmtIdr(r.difference)}${pct} [${status}]`;
                            },
                            afterBody: (items) => {
                                const idx = items[0]?.dataIndex ?? 0;
                                const r = rows[idx];
                                if (!r) return [];
                                if (isDelta) {
                                    return [
                                        `${labels.dayIncome}: ${fmtIdr(r.total)} (${r.transactions} ${labels.txUnit})`,
                                        `${labels.prevIncome}: ${fmtIdr(r.previous)} (${r.previous_count} ${labels.txUnit})`,
                                    ];
                                }
                                const sign = r.difference > 0 ? '+' : '';
                                const pct = r.percent !== null ? ` (${r.percent > 0 ? '+' : ''}${r.percent}%)` : '';
                                const status = r.trend === 'up' ? labels.up : (r.trend === 'down' ? labels.down : labels.same);
                                return [`${labels.difference}: ${sign}${fmtIdr(r.difference)}${pct} [${status}]`];
                            },
                        },
                    },
                },
            },
        };
    };

    let chartInstance = new ChartCtor(canvas, buildConfig('delta'));

    const group = document.querySelector(`[data-chart-mode-group="${@json($chartId)}"]`);
    if (group) {
        const buttons = group.querySelectorAll('button[data-chart-mode]');
        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-chart-mode') || 'delta';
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

    const langPicker = document.querySelector(`[data-report-lang-picker="${@json($chartId)}"]`);
    if (langPicker) {
        langPicker.addEventListener('change', () => {
            document.querySelectorAll(`[data-report-export-link="${@json($chartId)}"]`).forEach((link) => {
                const url = new URL(link.href, window.location.origin);
                url.searchParams.set('report_lang', langPicker.value);
                link.href = url.toString();
            });
        });
    }
});
</script>
