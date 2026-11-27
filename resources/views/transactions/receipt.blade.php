@php
    $business = \App\Models\BusinessSetting::current();
    $businessName = filled($business->business_name) ? $business->business_name : __('app.app_name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $transaction->invoice_number }} — Receipt</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white text-slate-900 p-6">
    <div class="max-w-xs mx-auto font-mono text-xs space-y-3">
        <div class="text-center border-b border-dashed border-slate-400 pb-3 space-y-0.5">
            @if($business->logo_url)
                <img src="{{ $business->logo_url }}" alt="{{ $businessName }}" class="h-12 w-auto mx-auto mb-1.5 object-contain">
            @endif
            <div class="text-base font-bold">{{ $businessName }}</div>
            @if(filled($business->tagline))
                <div class="text-[11px] text-slate-600">{{ $business->tagline }}</div>
            @endif
            @if(filled($business->address))
                <div class="text-[11px] text-slate-600">{{ $business->address }}</div>
            @endif
            @if(filled($business->phone))
                <div class="text-[11px] text-slate-600">{{ $business->phone }}</div>
            @endif
            <div class="pt-1">{{ $transaction->invoice_number }}</div>
            <div>@wib($transaction->transaction_at, 'Y-m-d H:i') WIB</div>
        </div>

        <div class="space-y-1 border-b border-dashed border-slate-400 pb-3">
            <div>Plate Number: <strong>{{ $transaction->plate_number }}</strong></div>
            <div>Vehicle Type: {{ $transaction->vehicleType?->name ?? '-' }}</div>
            <div>Customer: {{ $transaction->customer?->name ?? $transaction->customer_name ?? 'Walk-in Customer' }}</div>
            <div>Cashier: {{ $transaction->cashier?->name ?? '-' }}</div>
        </div>

        <div class="space-y-1 border-b border-dashed border-slate-400 pb-3">
            @foreach($transaction->items as $item)
                <div class="flex justify-between">
                    <span>{{ $item->service_name }} x{{ $item->quantity }}</span>
                    <span>{{ \App\Support\Currency::idr($item->subtotal) }}</span>
                </div>
            @endforeach
        </div>

        <div class="space-y-1">
            <div class="flex justify-between">
                <span>Subtotal</span>
                <span>{{ \App\Support\Currency::idr($transaction->subtotal) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Discount</span>
                <span>{{ \App\Support\Currency::idr($transaction->discount_amount) }}</span>
            </div>
            <div class="flex justify-between text-sm font-bold pt-1 border-t border-slate-300">
                <span>Total</span>
                <span>{{ \App\Support\Currency::idr($transaction->total_amount) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Payment Method</span>
                <span>{{ strtoupper($transaction->payment_method) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Payment Status</span>
                <span>{{ ucfirst($transaction->payment_status) }}</span>
            </div>
        </div>

        <div class="text-center text-[11px] text-slate-500 pt-2 border-t border-dashed border-slate-300">
            {{ filled($business->receipt_footer) ? $business->receipt_footer : __('pos.receipt_default_footer') }}
        </div>

        <div class="pt-3 text-center print:hidden">
            <button type="button" onclick="window.print()" class="min-h-[44px] px-4 py-2 rounded-lg bg-slate-900 text-white font-sans text-xs font-semibold cursor-pointer">
                Print Receipt
            </button>
        </div>
    </div>
</body>
</html>
