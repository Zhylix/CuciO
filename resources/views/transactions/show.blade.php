@extends('layouts.app')

@section('title', $transaction->invoice_number)

@section('content')
<div class="max-w-3xl bg-white rounded-xl border border-slate-200 p-6 space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-900">{{ $transaction->invoice_number }}</h2>
            <p class="text-xs text-slate-500">{{ $transaction->transaction_at?->format('Y-m-d H:i:s') }} (Asia/Jakarta)</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('transactions.receipt', $transaction) }}" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-medium">
                {{ __('pos.print_receipt') }}
            </a>
            <a href="{{ route('transactions.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium">
                {{ __('app.back') }}
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm bg-slate-50 rounded-lg p-4">
        <div>
            <div class="text-xs text-slate-500">{{ __('pos.plate_number') }}</div>
            <div class="font-semibold">{{ $transaction->plate_number }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">{{ __('pos.vehicle_type') }}</div>
            <div class="font-semibold">{{ $transaction->vehicleType?->name ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">{{ __('pos.washer') }}</div>
            <div class="font-semibold">{{ $transaction->washer?->name ?? '-' }}</div>
        </div>
        <div>
            <div class="text-xs text-slate-500">{{ __('pos.cashier') }}</div>
            <div class="font-semibold">{{ $transaction->cashier?->name ?? '-' }}</div>
        </div>
    </div>

    <table class="w-full text-sm">
        <thead class="border-b border-slate-200 text-xs text-slate-500 uppercase">
            <tr>
                <th class="py-2 text-left">{{ __('app.services') }}</th>
                <th class="py-2 text-right">{{ __('pos.unit_price') }}</th>
                <th class="py-2 text-right">{{ __('pos.quantity') }}</th>
                <th class="py-2 text-right">{{ __('pos.subtotal') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach($transaction->items as $item)
                <tr>
                    <td class="py-2.5 font-medium">{{ $item->service_name }}</td>
                    <td class="py-2.5 text-right">{{ \App\Support\Currency::idr($item->unit_price) }}</td>
                    <td class="py-2.5 text-right">{{ $item->quantity }}</td>
                    <td class="py-2.5 text-right font-semibold">{{ \App\Support\Currency::idr($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="border-t border-slate-200 pt-4 space-y-1 text-sm text-right">
        <div>{{ __('pos.subtotal') }}: <span class="font-medium">{{ \App\Support\Currency::idr($transaction->subtotal) }}</span></div>
        <div>{{ __('pos.discount') }}: <span class="font-medium">{{ \App\Support\Currency::idr($transaction->discount_amount) }}</span></div>
        <div class="text-lg font-bold text-slate-900">{{ __('pos.total') }}: {{ \App\Support\Currency::idr($transaction->total_amount) }}</div>
        <div class="text-xs text-slate-500">{{ __('pos.commission') }}: {{ \App\Support\Currency::idr($transaction->washer_commission) }}</div>
    </div>
</div>
@endsection
