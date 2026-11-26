<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $transaction->invoice_number }} — Receipt</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white text-slate-900 p-6">
    <div class="max-w-xs mx-auto font-mono text-xs space-y-3">
        <div class="text-center border-b border-dashed border-slate-400 pb-3">
            <div class="text-base font-bold">CuciO</div>
            <div>{{ $transaction->invoice_number }}</div>
            <div>{{ $transaction->transaction_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i') }} WIB</div>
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
            Thank you for visiting!
        </div>

        <div class="pt-3 text-center print:hidden">
            <button onclick="window.print()" class="px-4 py-2 rounded bg-slate-900 text-white font-sans text-xs">
                Print Receipt
            </button>
        </div>
    </div>
</body>
</html>
