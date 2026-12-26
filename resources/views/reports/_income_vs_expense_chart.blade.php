@php
    $chartId = $chartId ?? 'reportsIncomeVsExpenseChart';
    $compact = $compact ?? false;
    $comparison = $incomeVsExpense['comparison'] ?? [];
    $monthly = $incomeVsExpense['monthly_comparison'] ?? [];
    $dailySeries = collect($incomeVsExpense['daily_series'] ?? [])->values();

    $dateFormat = app()->getLocale() === 'id' ? 'd/m' : 'm-d';
    $fullDateFormat = app()->getLocale() === 'id' ? 'd/m/Y' : 'Y-m-d';

    $activeCmp = ($monthly['is_same_as_period'] ?? true) ? $comparison : $comparison;
    $netResult = (int) ($activeCmp['net_result'] ?? 0);
    $status = (string) ($activeCmp['status'] ?? 'breakeven');
    $statusLabel = match ($status) {
        'profit' => __('reports.analytics.status_profit'),
        'loss' => __('reports.analytics.status_loss'),
        default => __('reports.analytics.status_breakeven'),
    };
    $statusBadgeClass = match ($status) {
        'profit' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'loss' => 'bg-rose-100 text-rose-800 border-rose-200',
        default => 'bg-slate-100 text-slate-700 border-slate-200',
    };
    $bannerClass = match ($status) {
        'profit' => 'border-emerald-200 bg-emerald-50/70',
        'loss' => 'border-rose-200 bg-rose-50/70',
        default => 'border-slate-200 bg-slate-50/70',
    };

    $jsDaily = $dailySeries->map(fn (array $r) => [
        'date' => $r['date'],
        'short_date' => \Carbon\Carbon::parse((string) $r['date'])->format($dateFormat),
        'full_date' => \Carbon\Carbon::parse((string) $r['date'])->format($fullDateFormat),
        'income' => (int) $r['income'],
        'operational_expenses' => (int) $r['operational_expenses'],
        'washer_commissions' => (int) $r['washer_commissions'],
        'total_expense' => (int) $r['total_expense'],
        'net_result' => (int) $r['net_result'],
        'status' => $r['status'],
    ])->all();

    $jsSummary = [
        'income' => (int) ($activeCmp['income'] ?? 0),
        'operational_expenses' => (int) ($activeCmp['operational_expenses'] ?? 0),
        'washer_commissions' => (int) ($activeCmp['washer_commissions'] ?? 0),
        'total_expense' => (int) ($activeCmp['total_expense'] ?? 0),
        'net_result' => $netResult,
    ];
@endphp

<x-card :title="__('reports.analytics.comparison_title')" :subtitle="__('reports.analytics.comparison_subtitle')">
    <x-slot:actions>
        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusBadgeClass }}">
            {{ $statusLabel }}
        </span>
    </x-slot:actions>

    <div class="space-y-4">
        <!-- Profit / Loss Verdict Strip -->
        <div class="rounded-xl border p-3.5 {{ $bannerClass }}">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                        @if($monthly['is_same_as_period'] ?? false)
                            {{ __('reports.analytics.monthly_comparison_badge', ['month' => $monthly['month_label'] ?? '']) }}
                        @else
                            {{ __('reports.analytics.period_comparison_badge') }}
                        @endif
                    </div>
                    <div class="mt-1 flex flex-wrap items-baseline gap-2 tabular-nums">
                        <span class="text-xl sm:text-2xl font-extrabold {{ $netResult >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $netResult > 0 ? '+' . \App\Support\Currency::idr($netResult) : \App\Support\Currency::idr($netResult) }}
                        </span>
                        <span class="text-xs font-medium text-slate-600">
                            ({{ __('reports.analytics.profit_margin_label') }}: <strong>{{ $activeCmp['profit_margin_pct'] ?? 0 }}%</strong>
                            · {{ __('reports.analytics.expense_ratio_label') }}: <strong>{{ $activeCmp['expense_ratio_pct'] ?? 0 }}%</strong>)
                        </span>
                    </div>
                </div>

                @if(!($monthly['is_same_as_period'] ?? true))
                    @php $mNet = (int) ($monthly['net_result'] ?? 0); @endphp
                    <div class="rounded-lg bg-white/80 border border-slate-200/80 px-3 py-2 text-xs tabular-nums">
                        <div class="font-semibold text-slate-700">{{ __('reports.analytics.monthly_comparison_badge', ['month' => $monthly['month_label'] ?? '']) }}</div>
                        <div class="mt-0.5 text-slate-600">
                            {{ __('reports.analytics.bar_income') }}: <strong class="text-emerald-700">{{ \App\Support\Currency::idr($monthly['income'] ?? 0) }}</strong>
                            · {{ __('reports.analytics.bar_total_expense') }}: <strong class="text-rose-700">{{ \App\Support\Currency::idr($monthly['total_expense'] ?? 0) }}</strong>
                        </div>
                        <div class="mt-0.5 font-bold {{ $mNet >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ __('reports.analytics.net_result_label') }}: {{ $mNet > 0 ? '+' . \App\Support\Currency::idr($mNet) : \App\Support\Currency::idr($mNet) }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Chart Mode Switcher -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs" data-ie-mode-group="{{ $chartId }}">
                <button type="button"
                        data-ie-mode="summary"
                        class="px-3 py-1.5 rounded-md font-semibold bg-white text-slate-900 shadow-xs transition cursor-pointer">
                    {{ __('reports.analytics.mode_summary_bar') }}
                </button>
                <button type="button"
                        data-ie-mode="daily"
                        class="px-3 py-1.5 rounded-md font-medium text-slate-600 hover:text-slate-900 transition cursor-pointer">
                    {{ __('reports.analytics.mode_daily_bar') }}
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

    const summary = @json($jsSummary);
    const daily = @json($jsDaily);
    const isId = @json(app()->getLocale() === 'id');
    const labels = {
        income: @json(__('reports.analytics.bar_income')),
        operational: @json(__('reports.analytics.bar_operational')),
        commissions: @json(__('reports.analytics.bar_commissions')),
        totalExpense: @json(__('reports.analytics.bar_total_expense')),
        netProfit: @json(__('reports.analytics.bar_net_profit')),
        netLoss: @json(__('reports.analytics.bar_net_loss')),
        netResult: @json(__('reports.analytics.net_result_label')),
        yAxis: @json(__('reports.analytics.y_axis_idr')),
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
        if (mode === 'summary') {
            const netIsProfit = summary.net_result >= 0;
            return {
                type: 'bar',
                data: {
                    labels: [
                        labels.income,
                        labels.operational,
                        labels.commissions,
                        labels.totalExpense,
                        netIsProfit ? labels.netProfit : labels.netLoss,
                    ],
                    datasets: [{
                        label: labels.yAxis,
                        data: [
                            summary.income,
                            summary.operational_expenses,
                            summary.washer_commissions,
                            summary.total_expense,
                            summary.net_result,
                        ],
                        backgroundColor: [
                            'rgba(16, 185, 129, 0.85)',
                            'rgba(244, 63, 94, 0.80)',
                            'rgba(245, 158, 11, 0.80)',
                            'rgba(225, 29, 72, 0.90)',
                            netIsProfit ? 'rgba(2, 132, 199, 0.90)' : 'rgba(159, 18, 57, 0.90)',
                        ],
                        borderColor: [
                            '#059669',
                            '#e11d48',
                            '#d97706',
                            '#be123c',
                            netIsProfit ? '#0369a1' : '#881337',
                        ],
                        borderWidth: 1,
                        borderRadius: 6,
                        maxBarThickness: 56,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: '#334155', font: { size: 11, weight: '600' } },
                        },
                        y: {
                            border: { display: false },
                            grid: {
                                color: (ctx) => (ctx.tick && ctx.tick.value === 0 ? '#475569' : '#f1f5f9'),
                                lineWidth: (ctx) => (ctx.tick && ctx.tick.value === 0 ? 1.5 : 1),
                            },
                            title: { display: true, text: labels.yAxis, color: '#64748b', font: { size: 11, weight: '600' } },
                            ticks: { color: '#64748b', font: { size: 11 }, callback: formatCompactTick },
                        },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: (ctx) => {
                                    const val = ctx.parsed.y;
                                    const sign = ctx.dataIndex === 4 && val > 0 ? '+' : '';
                                    return `${ctx.label}: ${sign}${fmtIdr(val)}`;
                                },
                            },
                        },
                    },
                },
            };
        }

        return {
            type: 'bar',
            data: {
                labels: daily.map(r => r.short_date),
                datasets: [
                    {
                        label: labels.income,
                        data: daily.map(r => r.income),
                        backgroundColor: 'rgba(16, 185, 129, 0.85)',
                        borderColor: '#059669',
                        borderWidth: 1,
                        borderRadius: 4,
                        maxBarThickness: 24,
                    },
                    {
                        label: labels.totalExpense,
                        data: daily.map(r => r.total_expense),
                        backgroundColor: 'rgba(225, 29, 72, 0.85)',
                        borderColor: '#be123c',
                        borderWidth: 1,
                        borderRadius: 4,
                        maxBarThickness: 24,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b', font: { size: 11 } },
                    },
                    y: {
                        border: { display: false },
                        grid: { color: '#f1f5f9' },
                        title: { display: true, text: labels.yAxis, color: '#64748b', font: { size: 11, weight: '600' } },
                        ticks: { color: '#64748b', font: { size: 11 }, callback: formatCompactTick },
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
                            title: (items) => daily[items[0]?.dataIndex ?? 0]?.full_date ?? '',
                            label: (ctx) => `${ctx.dataset.label}: ${fmtIdr(ctx.parsed.y)}`,
                            afterBody: (items) => {
                                const r = daily[items[0]?.dataIndex ?? 0];
                                if (!r) return [];
                                const sign = r.net_result > 0 ? '+' : '';
                                return [
                                    `${labels.operational}: ${fmtIdr(r.operational_expenses)}`,
                                    `${labels.commissions}: ${fmtIdr(r.washer_commissions)}`,
                                    `${labels.netResult}: ${sign}${fmtIdr(r.net_result)}`,
                                ];
                            },
                        },
                    },
                },
            },
        };
    };

    let chartInstance = new ChartCtor(canvas, buildConfig('summary'));

    const group = document.querySelector(`[data-ie-mode-group="${@json($chartId)}"]`);
    if (group) {
        const buttons = group.querySelectorAll('button[data-ie-mode]');
        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-ie-mode') || 'summary';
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
