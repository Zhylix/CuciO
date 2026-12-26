<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', ($payload['report_lang'] ?? app()->getLocale()) === 'en' ? 'en' : 'id') }}">
<head>
    <meta charset="utf-8">
    <title>{{ $dataset['title'] }} — {{ $payload['business_name'] ?? __('app.app_name') }}</title>
    <style>
        @page { margin: 22px 26px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #0f172a;
            line-height: 1.4;
        }
        table { width: 100%; border-collapse: collapse; }
        .header-box {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .biz-name { font-size: 16px; font-weight: bold; color: #0f172a; margin: 0; }
        .biz-sub { font-size: 9px; color: #475569; margin-top: 2px; }
        .exec-badge {
            display: inline-block;
            background-color: #0f172a;
            color: #ffffff;
            font-size: 8px;
            font-weight: bold;
            padding: 4px 8px;
            border-radius: 3px;
            letter-spacing: 0.3px;
        }
        .doc-no { font-size: 8.5px; color: #475569; margin-top: 3px; }
        .memo-table {
            margin-bottom: 12px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
        }
        .memo-table td {
            padding: 4px 8px;
            font-size: 9px;
            border-bottom: 1px solid #e2e8f0;
        }
        .memo-label { width: 20%; color: #475569; font-weight: bold; }
        .memo-val { width: 30%; color: #0f172a; }
        .section-title {
            background-color: #1e293b;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: bold;
            padding: 5px 8px;
            margin-top: 10px;
            margin-bottom: 6px;
        }
        .kpi-table { margin-bottom: 10px; }
        .kpi-card {
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            padding: 6px 7px;
            vertical-align: top;
            width: 20%;
        }
        .kpi-label { font-size: 7.8px; color: #64748b; text-transform: uppercase; font-weight: bold; }
        .kpi-value { font-size: 11px; font-weight: bold; color: #0f172a; margin-top: 2px; }
        .kpi-hint { font-size: 7.5px; color: #64748b; margin-top: 2px; }
        .text-up { color: #047857; }
        .text-down { color: #be123c; }
        .text-same { color: #475569; }
        .pill-up {
            background-color: #d1fae5;
            color: #065f46;
            padding: 1px 5px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 7.8px;
        }
        .pill-down {
            background-color: #ffe4e6;
            color: #9f1239;
            padding: 1px 5px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 7.8px;
        }
        .pill-same {
            background-color: #f1f5f9;
            color: #334155;
            padding: 1px 5px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 7.8px;
        }
        .highlight-table { margin-bottom: 8px; }
        .highlight-cell {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 6px 8px;
            vertical-align: top;
            width: 33.33%;
        }
        .chart-caption {
            font-size: 8.5px;
            font-weight: bold;
            color: #334155;
            margin-bottom: 4px;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 4px 6px;
            text-align: left;
        }
        .data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            color: #0f172a;
            font-size: 8.2px;
        }
        .data-table tr:nth-child(even) td { background-color: #f8fafc; }
        .bar-grid { width: 100%; border-collapse: collapse; }
        .bar-grid td { border: none !important; background: transparent !important; padding: 0 !important; }
        .bar-left-wrap { width: 49%; text-align: right; vertical-align: middle; }
        .bar-axis { width: 2%; background-color: #64748b !important; }
        .bar-right-wrap { width: 49%; text-align: left; vertical-align: middle; }
        .bar-neg {
            display: inline-block;
            height: 9px;
            background-color: #e11d48;
            border-radius: 2px 0 0 2px;
        }
        .bar-pos {
            display: inline-block;
            height: 9px;
            background-color: #059669;
            border-radius: 0 2px 2px 0;
        }
        .bar-zero {
            display: inline-block;
            width: 4px;
            height: 4px;
            background-color: #94a3b8;
            border-radius: 2px;
        }
        .hbar-track {
            width: 100%;
            background-color: #e2e8f0;
            height: 9px;
            border-radius: 2px;
        }
        .hbar-green { height: 9px; background-color: #059669; }
        .hbar-red { height: 9px; background-color: #e11d48; }
        .hbar-amber { height: 9px; background-color: #d97706; }
        .hbar-blue { height: 9px; background-color: #0284c7; }
        .notes-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 7px 10px;
            margin-bottom: 14px;
        }
        .notes-box ul { margin: 3px 0 0 15px; padding: 0; }
        .notes-box li { margin-bottom: 3px; font-size: 8.6px; }
        .sign-wrap { page-break-inside: avoid; margin-top: 12px; }
        .sign-cell { width: 50%; text-align: center; vertical-align: top; padding: 4px 12px; }
        .sign-space { height: 48px; }
        .sign-name { font-weight: bold; text-decoration: underline; font-size: 9.5px; }
        .sign-role { font-size: 8.5px; color: #475569; }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
    </style>
</head>
<body>
    @php
        $p = $payload ?? null;
        $langMode = $p['report_lang'] ?? app()->getLocale();
        $tr = static fn (string $key, array $replace = []): string => \App\Services\ReportService::tr($key, $replace, $langMode);
        $bizName = $p['business_name'] ?? $tr('app.app_name');
        $summary = $p['summary'] ?? null;
        $movement = $p['movement'] ?? null;
        $todayCmp = $p['today_comparison'] ?? null;
        $yesterdayCmp = $p['yesterday_comparison'] ?? null;
        $visualBars = $p['visual_bar_rows'] ?? [];
        $dateFormat = $langMode === 'en' ? 'Y-m-d' : 'd/m/Y';
    @endphp

    <!-- Formal Executive Letterhead -->
    <div class="header-box">
        <table>
            <tr>
                <td style="width: 55%; vertical-align: top;">
                    <div class="biz-name">{{ $bizName }}</div>
                    @if(!empty($p['business_tagline']))
                        <div class="biz-sub">{{ $p['business_tagline'] }}</div>
                    @endif
                    @if(!empty($p['business_address']) || !empty($p['business_phone']))
                        <div class="biz-sub">
                            {{ $p['business_address'] ?? '' }}
                            @if(!empty($p['business_address']) && !empty($p['business_phone'])) · @endif
                            {{ $p['business_phone'] ?? '' }}
                        </div>
                    @endif
                </td>
                <td style="width: 45%; text-align: right; vertical-align: top;">
                    <span class="exec-badge">{{ $tr('reports.executive.badge') }}</span>
                    @if(!empty($p['doc_number']))
                        <div class="doc-no">{{ $tr('reports.executive.doc_number') }}: <strong>{{ $p['doc_number'] }}</strong></div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Disposition / Memo Metadata Table -->
    <table class="memo-table">
        <tr>
            <td class="memo-label">{{ $tr('reports.executive.to_label') }}</td>
            <td class="memo-val"><strong>{{ $p['recipient'] ?? $tr('reports.executive.sign_boss_title') }}</strong></td>
            <td class="memo-label">{{ $tr('reports.period') }}</td>
            <td class="memo-val">{{ $startDate }} {{ $tr('reports.to') }} {{ $endDate }}</td>
        </tr>
        <tr>
            <td class="memo-label">{{ $tr('reports.executive.prepared_by') }}</td>
            <td class="memo-val">{{ $p['prepared_by_name'] ?? '-' }} ({{ $p['prepared_by_role'] ?? '-' }})</td>
            <td class="memo-label">{{ $tr('reports.generated_at') }}</td>
            <td class="memo-val">{{ $generatedAt }}</td>
        </tr>
        <tr>
            <td class="memo-label">{{ $tr('reports.executive.subject') }}</td>
            <td colspan="3" class="memo-val"><strong>{{ $dataset['title'] }}</strong></td>
        </tr>
    </table>

    @if($summary)
        <!-- Section I: Executive Financial Summary -->
        <div class="section-title">{{ $tr('reports.executive.section_summary') }}</div>
        <table class="kpi-table">
            <tr>
                <td class="kpi-card">
                    <div class="kpi-label">{{ $tr('reports.metrics.net_revenue') }}</div>
                    <div class="kpi-value">{{ \App\Support\Currency::idr($summary['net_revenue']) }}</div>
                    <div class="kpi-hint">{{ $tr('reports.executive.paid_tx_short', ['count' => $summary['paid_transactions']]) }}</div>
                </td>
                <td class="kpi-card">
                    <div class="kpi-label">{{ $tr('reports.metrics.total_expenses') }}</div>
                    <div class="kpi-value text-down">{{ \App\Support\Currency::idr($summary['total_expenses']) }}</div>
                    <div class="kpi-hint">{{ $tr('reports.rows.gross_revenue') }}: {{ \App\Support\Currency::idr($summary['gross_revenue']) }}</div>
                </td>
                <td class="kpi-card">
                    <div class="kpi-label">{{ $tr('reports.metrics.washer_commissions') }}</div>
                    <div class="kpi-value">{{ \App\Support\Currency::idr($summary['washer_commissions']) }}</div>
                    <div class="kpi-hint">{{ $tr('reports.rows.total_discounts') }}: {{ \App\Support\Currency::idr($summary['total_discount']) }}</div>
                </td>
                <td class="kpi-card">
                    <div class="kpi-label">{{ $tr('reports.metrics.net_profit') }}</div>
                    <div class="kpi-value {{ $summary['net_profit'] >= 0 ? 'text-up' : 'text-down' }}">
                        {{ \App\Support\Currency::idr($summary['net_profit']) }}
                    </div>
                    <div class="kpi-hint">{{ $tr('reports.executive.profit_margin') }}: <strong>{{ $p['profit_margin'] ?? 0 }}%</strong></div>
                </td>
                <td class="kpi-card">
                    <div class="kpi-label">{{ $tr('reports.metrics.receivables') }}</div>
                    <div class="kpi-value">{{ \App\Support\Currency::idr($summary['unpaid_completed_amount'] ?? 0) }}</div>
                    <div class="kpi-hint">{{ $tr('reports.not_in_net_revenue', ['count' => $summary['unpaid_completed_count'] ?? 0]) }}</div>
                </td>
            </tr>
        </table>
    @endif

    @php
        $ieData = $p['income_vs_expense'] ?? null;
        $arrivalData = $p['customer_arrivals'] ?? null;
        $visualArrivals = $p['visual_arrival_rows'] ?? [];
    @endphp

    @if(is_array($ieData))
        @php
            $ieCmp = $ieData['comparison'] ?? [];
            $ieIncome = (int) ($ieCmp['income'] ?? 0);
            $ieOpExp = (int) ($ieCmp['operational_expenses'] ?? 0);
            $ieComm = (int) ($ieCmp['washer_commissions'] ?? 0);
            $ieTotalExp = (int) ($ieCmp['total_expense'] ?? 0);
            $ieNet = (int) ($ieCmp['net_result'] ?? 0);
            $ieProfit = $ieNet >= 0;
            $ieMax = max(1, $ieIncome, $ieTotalExp, abs($ieNet));
            $ieStatusText = match ($ieCmp['status'] ?? 'breakeven') {
                'profit' => $tr('reports.analytics.status_profit'),
                'loss' => $tr('reports.analytics.status_loss'),
                default => $tr('reports.analytics.status_breakeven'),
            };
        @endphp
        <div class="section-title">{{ $tr('reports.executive.section_income_vs_expense') }} — {{ $ieStatusText }}</div>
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
                    <td><div class="hbar-track"><div class="hbar-green" style="width: {{ min(100, (int) round(($ieIncome / $ieMax) * 100)) }}%;"></div></div></td>
                    <td class="text-right text-up"><strong>{{ \App\Support\Currency::idr($ieIncome) }}</strong></td>
                </tr>
                <tr>
                    <td>{{ $tr('reports.analytics.bar_operational') }}</td>
                    <td><div class="hbar-track"><div class="hbar-red" style="width: {{ min(100, (int) round(($ieOpExp / $ieMax) * 100)) }}%;"></div></div></td>
                    <td class="text-right text-down">{{ \App\Support\Currency::idr($ieOpExp) }}</td>
                </tr>
                <tr>
                    <td>{{ $tr('reports.analytics.bar_commissions') }}</td>
                    <td><div class="hbar-track"><div class="hbar-amber" style="width: {{ min(100, (int) round(($ieComm / $ieMax) * 100)) }}%;"></div></div></td>
                    <td class="text-right">{{ \App\Support\Currency::idr($ieComm) }}</td>
                </tr>
                <tr>
                    <td><strong>{{ $tr('reports.analytics.bar_total_expense') }}</strong></td>
                    <td><div class="hbar-track"><div class="hbar-red" style="width: {{ min(100, (int) round(($ieTotalExp / $ieMax) * 100)) }}%;"></div></div></td>
                    <td class="text-right text-down"><strong>{{ \App\Support\Currency::idr($ieTotalExp) }}</strong></td>
                </tr>
                <tr>
                    <td><strong>{{ $ieProfit ? $tr('reports.analytics.bar_net_profit') : $tr('reports.analytics.bar_net_loss') }} ({{ $ieCmp['profit_margin_pct'] ?? 0 }}%)</strong></td>
                    <td><div class="hbar-track"><div class="{{ $ieProfit ? 'hbar-blue' : 'hbar-red' }}" style="width: {{ min(100, (int) round((abs($ieNet) / $ieMax) * 100)) }}%;"></div></div></td>
                    <td class="text-right {{ $ieProfit ? 'text-up' : 'text-down' }}"><strong>{{ $ieNet > 0 ? '+' . \App\Support\Currency::idr($ieNet) : \App\Support\Currency::idr($ieNet) }}</strong></td>
                </tr>
            </tbody>
        </table>
    @endif

    @if(is_array($arrivalData) && !empty($visualArrivals))
        @php $arrSum = $arrivalData['summary'] ?? []; @endphp
        <div class="section-title">{{ $tr('reports.executive.section_customer_arrivals') }}</div>
        <div class="chart-caption">
            {{ $tr('reports.analytics.total_customers') }}: {{ $arrSum['total_customers'] ?? 0 }} {{ $tr('reports.analytics.customers_unit') }}
            · {{ $tr('reports.analytics.avg_customers_day') }}: {{ $arrSum['avg_per_day'] ?? 0 }}
        </div>
        <table class="data-table" style="margin-bottom: 10px;">
            <thead>
                <tr>
                    <th style="width: 13%;">{{ $tr('reports.headers.date') }}</th>
                    <th style="width: 12%;" class="text-right">{{ $tr('reports.analytics.col_customers') }}</th>
                    <th style="width: 16%;" class="text-right">{{ $tr('reports.analytics.col_dod_pct') }}</th>
                    <th style="width: 14%;" class="text-right">{{ $tr('reports.analytics.col_share_pct') }}</th>
                    <th style="width: 45%;">{{ $tr('reports.analytics.share_bar_label') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($visualArrivals as $aRow)
                    @php $dod = (float) $aRow['dod_percent']; @endphp
                    <tr>
                        <td>{{ $aRow['formatted_date'] }}</td>
                        <td class="text-right"><strong>{{ $aRow['customers'] }}</strong></td>
                        <td class="text-right {{ $dod > 0 ? 'text-up' : ($dod < 0 ? 'text-down' : 'text-same') }}">
                            {{ $dod > 0 ? '+' : '' }}{{ $dod }}%
                        </td>
                        <td class="text-right">{{ $aRow['share_percent'] }}%</td>
                        <td><div class="hbar-track"><div class="hbar-blue" style="width: {{ $aRow['share_bar_pct'] }}%;"></div></div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($movement)
        <!-- Section II: Daily Income Increase vs Decrease Analysis & Visual Bar Chart -->
        <div class="section-title">{{ $tr('reports.executive.section_daily_delta') }}</div>

        <table class="highlight-table">
            <tr>
                <!-- Today vs Yesterday -->
                <td class="highlight-cell">
                    <div class="kpi-label">{{ $tr('reports.executive.today_vs_yesterday') }}</div>
                    @if($todayCmp)
                        @php
                            $tDiff = (int) $todayCmp['difference'];
                            $tPill = $todayCmp['trend'] === 'up' ? 'pill-up' : ($todayCmp['trend'] === 'down' ? 'pill-down' : 'pill-same');
                            $tArrow = $todayCmp['trend'] === 'up' ? '▲' : ($todayCmp['trend'] === 'down' ? '▼' : '=');
                        @endphp
                        <div class="kpi-value">{{ \App\Support\Currency::idr($todayCmp['total']) }}</div>
                        <div class="kpi-hint">
                            {{ $tr('sales.previous') }}: {{ \App\Support\Currency::idr($todayCmp['previous']) }}
                            ({{ $tDiff > 0 ? '+' . \App\Support\Currency::idr($tDiff) : \App\Support\Currency::idr($tDiff) }})
                        </div>
                        <div style="margin-top: 4px;">
                            <span class="{{ $tPill }}">
                                {{ $tArrow }} {{ $tr('sales.' . $todayCmp['trend']) }}
                                @if($todayCmp['percent'] !== null)
                                    ({{ $todayCmp['percent'] > 0 ? '+' : '' }}{{ $todayCmp['percent'] }}%)
                                @endif
                            </span>
                        </div>
                    @endif
                </td>

                <!-- Yesterday vs D-2 -->
                <td class="highlight-cell">
                    <div class="kpi-label">
                        {{ $tr('reports.executive.yesterday_vs_prev') }}
                        @if($yesterdayCmp)
                            ({{ \Carbon\Carbon::parse($yesterdayCmp['key'])->format($dateFormat) }})
                        @endif
                    </div>
                    @if($yesterdayCmp)
                        @php
                            $yDiff = (int) $yesterdayCmp['difference'];
                            $yPill = $yesterdayCmp['trend'] === 'up' ? 'pill-up' : ($yesterdayCmp['trend'] === 'down' ? 'pill-down' : 'pill-same');
                            $yArrow = $yesterdayCmp['trend'] === 'up' ? '▲' : ($yesterdayCmp['trend'] === 'down' ? '▼' : '=');
                        @endphp
                        <div class="kpi-value">{{ \App\Support\Currency::idr($yesterdayCmp['total']) }}</div>
                        <div class="kpi-hint">
                            {{ $tr('sales.previous') }}: {{ \App\Support\Currency::idr($yesterdayCmp['previous']) }}
                            ({{ $yDiff > 0 ? '+' . \App\Support\Currency::idr($yDiff) : \App\Support\Currency::idr($yDiff) }})
                        </div>
                        <div style="margin-top: 4px;">
                            <span class="{{ $yPill }}">
                                {{ $yArrow }} {{ $tr('sales.' . $yesterdayCmp['trend']) }}
                                @if($yesterdayCmp['percent'] !== null)
                                    ({{ $yesterdayCmp['percent'] > 0 ? '+' : '' }}{{ $yesterdayCmp['percent'] }}%)
                                @endif
                            </span>
                        </div>
                    @endif
                </td>

                <!-- Period Recap -->
                <td class="highlight-cell">
                    <div class="kpi-label">{{ $tr('reports.executive.period_trend_recap') }}</div>
                    <div style="margin-top: 4px;">
                        <span class="pill-up">▲ {{ $tr('sales.days_up_count', ['count' => $movement['up_days']]) }}</span>
                        <span class="pill-down">▼ {{ $tr('sales.days_down_count', ['count' => $movement['down_days']]) }}</span>
                        <span class="pill-same">= {{ $tr('sales.days_same_count', ['count' => $movement['same_days']]) }}</span>
                    </div>
                    <div class="kpi-hint" style="margin-top: 5px;">
                        {{ $tr('reports.executive.avg_daily_income') }}: <strong>{{ \App\Support\Currency::idr($movement['average_daily']) }}</strong>
                    </div>
                    @if($movement['max_increase'])
                        <div class="kpi-hint">
                            {{ $tr('reports.executive.biggest_increase') }}:
                            <span class="text-up">+{{ \App\Support\Currency::idr($movement['max_increase']['difference']) }}</span>
                            ({{ \Carbon\Carbon::parse($movement['max_increase']['key'])->format($dateFormat) }})
                        </div>
                    @endif
                    @if($movement['max_decrease'])
                        <div class="kpi-hint">
                            {{ $tr('reports.executive.biggest_decrease') }}:
                            <span class="text-down">{{ \App\Support\Currency::idr($movement['max_decrease']['difference']) }}</span>
                            ({{ \Carbon\Carbon::parse($movement['max_decrease']['key'])->format($dateFormat) }})
                        </div>
                    @endif
                </td>
            </tr>
        </table>

        @if(!empty($visualBars))
            <div class="chart-caption">
                {{ $tr('reports.executive.bar_chart_caption') }}
                @if(($p['visual_bar_total_days'] ?? 0) > count($visualBars))
                    <span style="font-weight: normal; color: #64748b;">
                        — {{ $tr('reports.executive.bar_chart_truncated', ['shown' => count($visualBars), 'total' => $p['visual_bar_total_days']]) }}
                    </span>
                @endif
            </div>

            <table class="data-table" style="margin-bottom: 10px;">
                <thead>
                    <tr>
                        <th style="width: 11%;">{{ $tr('reports.executive.col_date') }}</th>
                        <th style="width: 15%;" class="text-right">{{ $tr('reports.executive.col_income') }}</th>
                        <th style="width: 15%;" class="text-right">{{ $tr('reports.executive.col_prev_income') }}</th>
                        <th style="width: 27%;" class="text-center">{{ $tr('reports.executive.col_visual_bar') }}</th>
                        <th style="width: 15%;" class="text-right">{{ $tr('reports.executive.col_delta') }}</th>
                        <th style="width: 17%;" class="text-center">{{ $tr('reports.executive.col_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($visualBars as $bRow)
                        @php
                            $bDiff = (int) $bRow['difference'];
                            $bPill = $bRow['trend'] === 'up' ? 'pill-up' : ($bRow['trend'] === 'down' ? 'pill-down' : 'pill-same');
                            $bArrow = $bRow['trend'] === 'up' ? '▲' : ($bRow['trend'] === 'down' ? '▼' : '=');
                        @endphp
                        <tr>
                            <td>{{ $bRow['formatted_date'] }}</td>
                            <td class="text-right">{{ \App\Support\Currency::idr($bRow['total']) }}</td>
                            <td class="text-right">{{ \App\Support\Currency::idr($bRow['previous']) }}</td>
                            <td>
                                <table class="bar-grid">
                                    <tr>
                                        <td class="bar-left-wrap">
                                            @if($bDiff < 0)
                                                <div class="bar-neg" style="width: {{ $bRow['bar_width_pct'] }}%;"></div>
                                            @endif
                                        </td>
                                        <td class="bar-axis">&nbsp;</td>
                                        <td class="bar-right-wrap">
                                            @if($bDiff > 0)
                                                <div class="bar-pos" style="width: {{ $bRow['bar_width_pct'] }}%;"></div>
                                            @elseif($bDiff === 0)
                                                <div class="bar-zero"></div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            </td>
                            <td class="text-right {{ $bDiff > 0 ? 'text-up' : ($bDiff < 0 ? 'text-down' : 'text-same') }}">
                                {{ $bDiff > 0 ? '+' . \App\Support\Currency::idr($bDiff) : \App\Support\Currency::idr($bDiff) }}
                            </td>
                            <td class="text-center">
                                <span class="{{ $bPill }}">
                                    {{ $bArrow }} {{ $tr('sales.' . $bRow['trend']) }}@if($bRow['percent'] !== null) ({{ $bRow['percent'] > 0 ? '+' : '' }}{{ $bRow['percent'] }}%)@endif
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif

    <!-- Section III: Detailed Report Dataset Table -->
    <div class="section-title">{{ $tr('reports.executive.section_detail', ['title' => $dataset['title']]) }}</div>
    <table class="data-table">
        <thead>
            <tr>
                @foreach($dataset['headers'] as $header)
                    <th>{{ $header }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($dataset['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($dataset['headers']) }}" class="text-center">{{ $tr('reports.no_data') }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Section IV: Executive Evaluation Notes & Sign-Off -->
    @if(!empty($p['executive_notes']))
        <div class="section-title">{{ $tr('reports.executive.section_notes') }}</div>
        <div class="notes-box">
            <ul>
                @foreach($p['executive_notes'] as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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
