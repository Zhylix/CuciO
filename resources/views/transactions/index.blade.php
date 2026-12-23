@extends('layouts.app')

@section('title', __('app.transactions'))

@section('content')
<div class="space-y-4">
    @can('create', \App\Models\Transaction::class)
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xs text-slate-500">
                {{ __('pos.transaction_at_hint') }}
            </p>
            <x-button :href="route('pos.index')" variant="primary" size="md">
                <x-icon name="plus" class="w-4 h-4" />
                <span>{{ __('pos.add_transaction') }}</span>
            </x-button>
        </div>
    @endcan

    @if(($unpaidCompletedCount ?? 0) > 0)
        <x-alert variant="warning" :title="__('app.unpaid_completed_title')">
            {{ __('app.unpaid_completed_count', ['count' => $unpaidCompletedCount]) }} ·
            <span class="font-bold tabular-nums">{{ \App\Support\Currency::idr($unpaidCompletedTotal) }}</span>
            — {{ __('app.unpaid_completed_hint') }}

            <x-slot:actions>
                <x-button :href="route('transactions.index', ['wash_status' => 'completed', 'payment_status' => 'unpaid'])" variant="warning" size="sm">
                    {{ __('app.filter') }}
                </x-button>
            </x-slot:actions>
        </x-alert>
    @endif

    <x-card>
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap gap-3 items-end">
            <x-input
                name="search"
                :label="__('app.search')"
                :value="request('search')"
                :placeholder="__('pos.invoice_number') . ' / ' . __('pos.plate_number')"
                wrapperClass="w-full lg:min-w-[180px] lg:w-auto"
            />

            <x-select name="wash_status" :label="__('pos.wash_status')" wrapperClass="w-full lg:min-w-[140px] lg:w-auto">
                <option value="">{{ __('app.all') }}</option>
                @foreach(['waiting', 'washing', 'ready', 'completed'] as $status)
                    <option value="{{ $status }}" @selected(request('wash_status') === $status)>{{ __('pos.wash_statuses.' . $status) }}</option>
                @endforeach
            </x-select>

            <x-select name="payment_status" :label="__('pos.payment_status')" wrapperClass="w-full lg:min-w-[130px] lg:w-auto">
                <option value="">{{ __('app.all') }}</option>
                <option value="paid" @selected(request('payment_status') === 'paid')>{{ __('pos.payment_statuses.paid') }}</option>
                <option value="unpaid" @selected(request('payment_status') === 'unpaid')>{{ __('pos.payment_statuses.unpaid') }}</option>
            </x-select>

            <x-select name="payment_method" :label="__('pos.payment_method')" wrapperClass="w-full lg:min-w-[130px] lg:w-auto">
                <option value="">{{ __('app.all') }}</option>
                @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                    <option value="{{ $method }}" @selected(request('payment_method') === $method)>{{ __('pos.payment_methods.' . $method) }}</option>
                @endforeach
            </x-select>

            <x-input type="date" name="date_from" :label="__('app.date') . ' (From)'" :value="request('date_from')" />
            <x-input type="date" name="date_to" :label="__('app.date') . ' (To)'" :value="request('date_to')" />

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:col-span-2 lg:col-span-1">
                <x-button type="submit" variant="dark" size="md" class="w-full sm:w-auto">{{ __('app.filter') }}</x-button>
                @if(request()->anyFilled(['search', 'wash_status', 'payment_status', 'payment_method', 'date_from', 'date_to']))
                    <x-button :href="route('transactions.index')" variant="secondary" size="md" class="w-full sm:w-auto">{{ __('app.reset') }}</x-button>
                @endif
            </div>
        </form>
    </x-card>

    <x-table>
        <thead>
            <tr>
                <th>{{ __('pos.invoice_number') }}</th>
                <th>{{ __('app.date') }}</th>
                <th>{{ __('pos.plate_number') }}</th>
                <th>{{ __('pos.wash_status') }}</th>
                <th>{{ __('pos.payment_status') }}</th>
                <th class="text-right">{{ __('pos.total') }}</th>
                <th class="text-right">{{ __('app.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $tx)
                @php
                    $washVariant = match($tx->wash_status) {
                        'waiting' => 'neutral',
                        'washing' => 'info',
                        'ready' => 'brand',
                        'completed' => 'success',
                        default => 'neutral',
                    };
                @endphp
                <tr>
                    <td class="font-medium font-mono text-xs">
                        <a href="{{ route('transactions.show', $tx) }}" class="text-brand-700 hover:text-brand-800 hover:underline">{{ $tx->invoice_number }}</a>
                    </td>
                    <td class="text-slate-500 tabular-nums whitespace-nowrap">@wib($tx->transaction_at, 'Y-m-d H:i')</td>
                    <td class="font-semibold font-mono text-slate-900">{{ $tx->plate_number }}</td>
                    <td>
                        <x-badge :variant="$washVariant" size="sm" dot>
                            {{ __('pos.wash_statuses.' . $tx->wash_status) }}
                        </x-badge>
                    </td>
                    <td>
                        <x-badge :variant="$tx->payment_status === 'paid' ? 'success' : 'danger'" size="sm">
                            {{ __('pos.payment_statuses.' . $tx->payment_status) }}
                        </x-badge>
                    </td>
                    <td class="text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">{{ \App\Support\Currency::idr($tx->total_amount) }}</td>
                    <td class="text-right whitespace-nowrap space-x-2">
                        @can('edit', $tx)
                            <a href="{{ route('transactions.edit', $tx) }}" class="text-xs font-medium text-brand-700 hover:text-brand-800 hover:underline">{{ __('app.edit') }}</a>
                        @endcan
                        <a href="{{ route('transactions.receipt', $tx) }}" class="text-xs font-medium text-slate-600 hover:text-slate-900 hover:underline">{{ __('pos.receipt') }}</a>
                        @can('delete', $tx)
                            <form action="{{ route('transactions.destroy', $tx) }}" method="POST" class="inline"
                                  onsubmit="const r = prompt('Alasan pembatalan (void) transaksi (min. 5 karakter):'); if (!r || r.trim().length < 5) { alert('Alasan void wajib diisi minimal 5 karakter.'); return false; } this.querySelector('input[name=reason]').value = r.trim(); return true;">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="reason" value="">
                                <button type="submit" class="min-h-[44px] lg:min-h-0 px-2.5 lg:px-0 inline-flex items-center text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">Void</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-empty-state icon="receipt" :title="__('app.no_data')" />
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($transactions->hasPages())
            <x-slot:pagination>{{ $transactions->links() }}</x-slot:pagination>
        @endif
    </x-table>
</div>
@endsection
