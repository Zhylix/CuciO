@extends('layouts.app')

@section('title', __('app.transactions'))

@section('content')
<div class="space-y-4">
    <form method="GET" class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs text-slate-500 mb-1">{{ __('app.search') }}</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="{{ __('pos.invoice_number') }} / {{ __('pos.plate_number') }}"
                   class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">{{ __('pos.wash_status') }}</label>
            <select name="wash_status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">{{ __('app.all') }}</option>
                @foreach(['waiting', 'washing', 'ready', 'completed'] as $status)
                    <option value="{{ $status }}" @selected(request('wash_status') === $status)>{{ __('pos.wash_statuses.' . $status) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">{{ __('pos.payment_status') }}</label>
            <select name="payment_status" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">{{ __('app.all') }}</option>
                <option value="paid" @selected(request('payment_status') === 'paid')>{{ __('pos.payment_statuses.paid') }}</option>
                <option value="unpaid" @selected(request('payment_status') === 'unpaid')>{{ __('pos.payment_statuses.unpaid') }}</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">{{ __('pos.payment_method') }}</label>
            <select name="payment_method" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                <option value="">{{ __('app.all') }}</option>
                @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                    <option value="{{ $method }}" @selected(request('payment_method') === $method)>{{ __('pos.payment_methods.' . $method) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">{{ __('app.date') }} (From)</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs text-slate-500 mb-1">{{ __('app.date') }} (To)</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <button type="submit" class="px-4 py-1.5 rounded-lg bg-slate-900 text-white text-sm font-medium">{{ __('app.filter') }}</button>
        <a href="{{ route('transactions.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-sm">{{ __('app.reset') }}</a>
    </form>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">{{ __('pos.invoice_number') }}</th>
                        <th class="px-4 py-3">{{ __('app.date') }}</th>
                        <th class="px-4 py-3">{{ __('pos.plate_number') }}</th>
                        <th class="px-4 py-3">{{ __('pos.wash_status') }}</th>
                        <th class="px-4 py-3">{{ __('pos.payment_status') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('pos.total') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                        <tr>
                            <td class="px-4 py-3 font-medium">
                                <a href="{{ route('transactions.show', $tx) }}" class="text-sky-600 hover:underline">{{ $tx->invoice_number }}</a>
                            </td>
                            <td class="px-4 py-3 text-slate-500">{{ $tx->transaction_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $tx->plate_number }}</td>
                            <td class="px-4 py-3">{{ __('pos.wash_statuses.' . $tx->wash_status) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $tx->payment_status === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ __('pos.payment_statuses.' . $tx->payment_status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">{{ \App\Support\Currency::idr($tx->total_amount) }}</td>
                            <td class="px-4 py-3 text-right space-x-2">
                                <a href="{{ route('transactions.receipt', $tx) }}" class="text-xs text-slate-600 hover:underline">{{ __('pos.receipt') }}</a>
                                @can('delete', $tx)
                                    <form action="{{ route('transactions.destroy', $tx) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-600 hover:underline">{{ __('app.delete') }}</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
