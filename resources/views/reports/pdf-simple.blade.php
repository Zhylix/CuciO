<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', ($payload['report_lang'] ?? app()->getLocale()) === 'en' ? 'en' : 'id') }}">
<head>
    <meta charset="utf-8">
    <title>{{ $dataset['title'] }} — {{ $payload['business_name'] ?? __('app.app_name') }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #0f172a; line-height: 1.4; }
        table { width: 100%; border-collapse: collapse; }
        .header-box { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 10px; }
        .biz-name { font-size: 16px; font-weight: bold; color: #0f172a; margin: 0; }
        .biz-sub { font-size: 8.8px; color: #475569; margin-top: 2px; }
        .badge { display: inline-block; background: #0f172a; color: #fff; font-size: 8px; font-weight: bold; padding: 4px 8px; border-radius: 3px; }
        .meta { font-size: 8.5px; color: #475569; margin-top: 3px; }
        .section-title { background: #1e293b; color: #fff; font-size: 9.5px; font-weight: bold; padding: 5px 8px; margin-top: 10px; margin-bottom: 6px; }
        .kpi-card { border: 1px solid #cbd5e1; padding: 8px 10px; width: 33.33%; vertical-align: top; }
        .kpi-label { font-size: 8px; color: #64748b; text-transform: uppercase; font-weight: bold; }
        .kpi-value { font-size: 13px; font-weight: bold; margin-top: 3px; }
        .kpi-hint { font-size: 8px; color: #64748b; margin-top: 2px; }
        .text-up { color: #047857; }
        .text-down { color: #be123c; }
        .text-brand { color: #0369a1; }
        .verdict-profit { background: #ecfdf5; border: 1px solid #a7f3d0; }
        .verdict-loss { background: #fff1f2; border: 1px solid #fecdd3; }
        .bar-track { width: 100%; background: #e2e8f0; height: 11px; border-radius: 3px; overflow: hidden; }
        .bar-fill-green { height: 11px; background: #059669; }
        .bar-fill-red { height: 11px; background: #e11d48; }
        .bar-fill-amber { height: 11px; background: #d97706; }
        .bar-fill-blue { height: 11px; background: #0284c7; }
        .data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        .data-table th { background: #f1f5f9; font-weight: bold; font-size: 8.2px; }
        .data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .sign-wrap { page-break-inside: avoid; margin-top: 14px; }
        .sign-cell { width: 50%; text-align: center; vertical-align: top; padding: 4px 12px; }
        .sign-space { height: 42px; }
        .sign-name { font-weight: bold; text-decoration: underline; font-size: 9.5px; }
        .sign-role { font-size: 8.5px; color: #475569; }
    </style>
</head>
<body>
@php
    $p = $payload ?? [];
    $langMode = $p['report_lang'] ?? app()->getLocale();
    $tr = static fn (string $key, array $replace = []): string => \App\Services\ReportService::tr($key, $replace, $langMode);
    $bizName = $p['business_name'] ?? $tr('app.app_name');
    $ie = $p['income_vs_expense'] ?? [];
    $cmp = $ie['comparison'] ?? [];
    $arrivals = $p['customer_arrivals'] ?? [];
    $arrivalSummary = $arrivals['summary'] ?? [];
    $visualArrivals = $p['visual_arrival_rows'] ?? [];

    $incomeVal = (int) ($cmp['income'] ?? 0);
    $opExpVal = (int) ($cmp['operational_expenses'] ?? 0);
    $commVal = (int) ($cmp['washer_commissions'] ?? 0);
    $totalExpVal = (int) ($cmp['total_expense'] ?? 0);
    $netVal = (int) ($cmp['net_result'] ?? 0);
    $isProfit = $netVal >= 0;
    $maxBarVal = max(1, $incomeVal, $totalExpVal, abs($netVal));

    $statusText = match ($cmp['status'] ?? 'breakeven') {
        'profit' => $tr('reports.analytics.status_profit'),
        'loss' => $tr('reports.analytics.status_loss'),
        default => $tr('reports.analytics.status_breakeven'),
    };
@endphp

<div class="header-box">
    <table>
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="biz-name">{{ $bizName }}</div>
                <div class="biz-sub">{{ $tr('reports.period') }}: <strong>{{ $startDate }} {{ $tr('reports.to') }} {{ $endDate }}</strong></div>
                <div class="biz-sub">{{ $tr('reports.generated_at') }}: {{ $generatedAt }}</div>
            </td>
            <td style="width: 45%; text-align: right; vertical-align: top;">
                <span class="badge">{{ $tr('reports.executive.simple_badge') }}</span>
                @if(!empty($p['doc_number']))
                    <div class="meta">{{ $tr('reports.executive.doc_number') }}: <strong>{{ $p['doc_number'] }}</strong></div>
                @endif
            </td>
        </tr>
    </table>
</div>

<!-- 3 Core Financial Cards -->
<table style="margin-bottom: 10px;">
    <tr>
        <td class="kpi-card">
            <div class="kpi-label">{{ $tr('reports.analytics.total_income') }}</div>
            <div class="kpi-value text-up">{{ \App\Support\Currency::idr($incomeVal) }}</div>
            <div class="kpi-hint">{{ $tr('reports.executive.paid_tx_short', ['count' => $p['summary']['paid_transactions'] ?? 0]) }}</div>
        </td>
        <td class="kpi-card">
            <div class="kpi-label">{{ $tr('reports.analytics.total_outflow') }}</div>
            <div class="kpi-value text-down">{{ \App\Support\Currency::idr($totalExpVal) }}</div>
            <div class="kpi-hint">{{ $tr('reports.analytics.operational_expenses') }}: {{ \App\Support\Currency::idr($opExpVal) }} · {{ $tr('reports.analytics.washer_commissions') }}: {{ \App\Support\Currency::idr($commVal) }}</div>
        </td>
        <td class="kpi-card {{ $isProfit ? 'verdict-profit' : 'verdict-loss' }}">
            <div class="kpi-label">{{ $tr('reports.analytics.net_result_label') }} ({{ $statusText }})</div>
            <div class="kpi-value {{ $isProfit ? 'text-up' : 'text-down' }}">{{ $netVal > 0 ? '+' . \App\Support\Currency::idr($netVal) : \App\Support\Currency::idr($netVal) }}</div>
            <div class="kpi-hint">{{ $tr('reports.analytics.profit_margin_label') }}: <strong>{{ $cmp['profit_margin_pct'] ?? 0 }}%</strong></div>
        </td>
    </tr>
</table>

<!-- Visual Bar Chart: Income vs Expenses & Net Profit/Loss -->
<div class="section-title">{{ $tr('reports.executive.section_income_vs_expense') }}</div>
<table class="data-table" style="margin-bottom: 10px;">
    <thead>
        <tr>
            <th style="width: 28%;">{{ $tr('reports.headers.metric') }}</th>
            <th style="width: 50%;">{{ $tr('reports.analytics.comparison_title') }}</th>
            <th style="width: 22%;" class="text-right">{{ $tr('reports.headers.amount') }}</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td><strong>{{ $tr('reports.analytics.bar_income') }}</strong></td>
            <td><div class="bar-track"><div class="bar-fill-green" style="width: {{ min(100, (int) round(($incomeVal / $maxBarVal) * 100)) }}%;"></div></div></td>
            <td class="text-right text-up"><strong>{{ \App\Support\Currency::idr($incomeVal) }}</strong></td>
        </tr>
        <tr>
            <td>{{ $tr('reports.analytics.bar_operational') }}</td>
            <td><div class="bar-track"><div class="bar-fill-red" style="width: {{ min(100, (int) round(($opExpVal / $maxBarVal) * 100)) }}%;"></div></div></td>
            <td class="text-right text-down">{{ \App\Support\Currency::idr($opExpVal) }}</td>
        </tr>
        <tr>
            <td>{{ $tr('reports.analytics.bar_commissions') }}</td>
            <td><div class="bar-track"><div class="bar-fill-amber" style="width: {{ min(100, (int) round(($commVal / $maxBarVal) * 100)) }}%;"></div></div></td>
            <td class="text-right">{{ \App\Support\Currency::idr($commVal) }}</td>
        </tr>
        <tr>
            <td><strong>{{ $tr('reports.analytics.bar_total_expense') }}</strong></td>
            <td><div class="bar-track"><div class="bar-fill-red" style="width: {{ min(100, (int) round(($totalExpVal / $maxBarVal) * 100)) }}%;"></div></div></td>
            <td class="text-right text-down"><strong>{{ \App\Support\Currency::idr($totalExpVal) }}</strong></td>
        </tr>
        <tr>
            <td><strong>{{ $isProfit ? $tr('reports.analytics.bar_net_profit') : $tr('reports.analytics.bar_net_loss') }}</strong></td>
            <td><div class="bar-track"><div class="{{ $isProfit ? 'bar-fill-blue' : 'bar-fill-red' }}" style="width: {{ min(100, (int) round((abs($netVal) / $maxBarVal) * 100)) }}%;"></div></div></td>
            <td class="text-right {{ $isProfit ? 'text-up' : 'text-down' }}"><strong>{{ $netVal > 0 ? '+' . \App\Support\Currency::idr($netVal) : \App\Support\Currency::idr($netVal) }}</strong></td>
        </tr>
    </tbody>
</table>

<!-- Visual Bar Chart: Daily Customer Arrival Percentage -->
<div class="section-title">{{ $tr('reports.executive.section_customer_arrivals') }}</div>
<div style="font-size: 8.5px; color: #334155; margin-bottom: 5px;">
    {{ $tr('reports.analytics.total_customers') }}: <strong>{{ $arrivalSummary['total_customers'] ?? 0 }} {{ $tr('reports.analytics.customers_unit') }}</strong>
    · {{ $tr('reports.analytics.avg_customers_day') }}: <strong>{{ $arrivalSummary['avg_per_day'] ?? 0 }}</strong>
</div>
<table class="data-table">
    <thead>
        <tr>
            <th style="width: 14%;">{{ $tr('reports.headers.date') }}</th>
            <th style="width: 12%;" class="text-right">{{ $tr('reports.analytics.col_customers') }}</th>
            <th style="width: 16%;" class="text-right">{{ $tr('reports.analytics.col_dod_pct') }}</th>
            <th style="width: 14%;" class="text-right">{{ $tr('reports.analytics.col_share_pct') }}</th>
            <th style="width: 44%;">{{ $tr('reports.analytics.share_bar_label') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse($visualArrivals as $aRow)
            @php $dod = (float) $aRow['dod_percent']; @endphp
            <tr>
                <td>{{ $aRow['formatted_date'] }}</td>
                <td class="text-right"><strong>{{ $aRow['customers'] }}</strong></td>
                <td class="text-right {{ $dod > 0 ? 'text-up' : ($dod < 0 ? 'text-down' : '') }}">
                    {{ $dod > 0 ? '+' : '' }}{{ $dod }}%
                </td>
                <td class="text-right">{{ $aRow['share_percent'] }}%</td>
                <td>
                    <div class="bar-track">
                        <div class="bar-fill-blue" style="width: {{ $aRow['share_bar_pct'] }}%;"></div>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="text-center">{{ $tr('reports.no_data') }}</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="sign-wrap">
    <table>
        <tr>
            <td class="sign-cell">
                <div>{{ $tr('reports.executive.sign_prepared') }}</div>
                <div class="sign-space"></div>
                <div class="sign-name">{{ $p['prepared_by_name'] ?? '-' }}</div>
                <div class="sign-role">{{ $p['prepared_by_role'] ?? '' }}</div>
            </td>
            <td class="sign-cell">
                <div>{{ $tr('reports.executive.sign_approved') }}</div>
                <div class="sign-space"></div>
                <div class="sign-name">( __________________________ )</div>
                <div class="sign-role">{{ $tr('reports.executive.sign_boss_title') }} — {{ $bizName }}</div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
