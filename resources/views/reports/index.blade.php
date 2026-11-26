@extends('layouts.app')

@section('title', 'Financial & Operational Reports')

@section('content')
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900">{{ $dataset['title'] }}</h2>
            <p class="text-xs text-slate-500">All reports and exports are standardized in English (IDR, Asia/Jakarta).</p>
        </div>

        <form method="GET" class="flex flex-wrap items-end gap-3 print:hidden">
            <div>
                <label class="block text-xs text-slate-500 mb-1">Report Type</label>
                <select name="type" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                    @foreach($reportTypes as $key => $label)
                        <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">Start Date</label>
                <input type="date" name="start_date" value="{{ $summary['start_date'] }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-500 mb-1">End Date</label>
                <input type="date" name="end_date" value="{{ $summary['end_date'] }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-sm font-medium">Filter</button>
            <a href="{{ route('reports.export-excel', ['type' => $type, 'start_date' => $summary['start_date'], 'end_date' => $summary['end_date']]) }}"
               class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-sm font-medium">Export Excel</a>
            <a href="{{ route('reports.export-pdf', ['type' => $type, 'start_date' => $summary['start_date'], 'end_date' => $summary['end_date']]) }}"
               class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-sm font-medium">Export PDF</a>
        </form>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs text-slate-500">Net Revenue</div>
            <div class="text-xl font-bold text-slate-900 mt-1">{{ \App\Support\Currency::idr($summary['net_revenue']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs text-slate-500">Total Expenses</div>
            <div class="text-xl font-bold text-rose-600 mt-1">{{ \App\Support\Currency::idr($summary['total_expenses']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs text-slate-500">Washer Commissions</div>
            <div class="text-xl font-bold text-amber-600 mt-1">{{ \App\Support\Currency::idr($summary['washer_commissions']) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs text-slate-500">Net Profit</div>
            <div class="text-xl font-bold {{ $summary['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }} mt-1">
                {{ \App\Support\Currency::idr($summary['net_profit']) }}
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    @foreach($dataset['headers'] as $header)
                        <th class="py-2 pr-4">{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($dataset['rows'] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td class="py-2 pr-4">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($dataset['headers']) }}" class="py-6 text-center text-slate-500">No data available for selected period.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
