@extends('layouts.app')

@section('title', $transaction->invoice_number)

@section('content')
<div class="max-w-3xl space-y-6">
    <x-card>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 font-mono tracking-tight">{{ $transaction->invoice_number }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5 tabular-nums">@wib($transaction->transaction_at, 'Y-m-d H:i:s') (Asia/Jakarta)</p>
                </div>
                <div class="flex items-center gap-2">
                    @can('edit', $transaction)
                        <x-button :href="route('transactions.edit', $transaction)" variant="primary" size="sm">
                            {{ __('app.edit') }}
                        </x-button>
                    @endcan
                    <x-button :href="route('transactions.receipt', $transaction)" variant="dark" size="sm">
                        {{ __('pos.print_receipt') }}
                    </x-button>
                    <x-button :href="route('transactions.index')" variant="secondary" size="sm">
                        {{ __('app.back') }}
                    </x-button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm bg-slate-50/80 border border-slate-100 rounded-xl p-4">
                <div>
                    <div class="text-xs text-slate-500">{{ __('pos.plate_number') }}</div>
                    <div class="font-semibold font-mono text-slate-900 mt-0.5">{{ $transaction->plate_number }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">{{ __('pos.vehicle_type') }}</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $transaction->vehicleType?->name ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">{{ __('pos.washer') }}</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $transaction->washer?->name ?? '-' }}</div>
                </div>
                <div>
                    <div class="text-xs text-slate-500">{{ __('pos.cashier') }}</div>
                    <div class="font-semibold text-slate-900 mt-0.5">{{ $transaction->cashier?->name ?? '-' }}</div>
                </div>
            </div>

            <x-table>
                <thead>
                    <tr>
                        <th>{{ __('app.services') }}</th>
                        <th class="text-right">{{ __('pos.unit_price') }}</th>
                        <th class="text-right">{{ __('pos.quantity') }}</th>
                        <th class="text-right">{{ __('pos.subtotal') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transaction->items as $item)
                        <tr class="{{ $item->is_deduction ? 'bg-rose-50/40' : '' }}">
                            <td class="font-medium {{ $item->is_deduction ? 'text-rose-700' : 'text-slate-900' }}">
                                <span>{{ $item->service_name }}</span>
                                @if($item->is_deduction)
                                    <span class="ml-1.5 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700">{{ __('pos.deduction_badge') }}</span>
                                @endif
                            </td>
                            <td class="text-right tabular-nums {{ $item->is_deduction ? 'text-rose-700' : '' }}">{{ \App\Support\Currency::idr($item->unit_price) }}</td>
                            <td class="text-right tabular-nums">{{ $item->quantity }}</td>
                            <td class="text-right font-semibold tabular-nums {{ $item->is_deduction ? 'text-rose-700' : 'text-slate-900' }}">{{ \App\Support\Currency::idr($item->subtotal) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>

            <div class="border-t border-slate-100 pt-4 space-y-1.5 text-sm text-right tabular-nums">
                <div class="text-slate-600">{{ __('pos.subtotal') }}: <span class="font-medium text-slate-900">{{ \App\Support\Currency::idr($transaction->subtotal) }}</span></div>
                <div class="text-slate-600">{{ __('pos.discount') }}: <span class="font-medium text-slate-900">{{ \App\Support\Currency::idr($transaction->discount_amount) }}</span></div>
                <div class="text-lg font-bold text-slate-900">{{ __('pos.total') }}: {{ \App\Support\Currency::idr($transaction->total_amount) }}</div>
                <div class="text-xs text-slate-500">{{ __('pos.commission') }}: {{ \App\Support\Currency::idr($transaction->washer_commission) }}</div>
            </div>
        </div>
    </x-card>
</div>
@endsection
