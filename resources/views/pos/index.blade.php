@extends('layouts.app')

@section('title', __('pos.title'))

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6" x-data="{
    vehicleTypeId: '',
    priceMap: @js($priceMap),
    selected: {},
    discount: 0,
    discountDisplay: '',
    onDiscountInput(e) {
        const digits = e.target.value.replace(/\D/g, '');
        this.discount = digits ? Number(digits) : 0;
        this.discountDisplay = digits ? this.formatIdr(this.discount) : '';
    },
    priceFor(serviceId) {
        const entry = this.priceMap[serviceId];
        if (!entry) return 0;
        if (this.vehicleTypeId && entry.by_vehicle && entry.by_vehicle[this.vehicleTypeId] !== undefined) {
            return entry.by_vehicle[this.vehicleTypeId];
        }
        return entry.default || 0;
    },
    toggleService(id, name) {
        if (this.selected[id]) {
            delete this.selected[id];
        } else {
            this.selected[id] = { id, name, qty: 1, washer_id: '' };
        }
    },
    subtotal() {
        return Object.values(this.selected).reduce((sum, item) => sum + (this.priceFor(item.id) * item.qty), 0);
    },
    total() {
        return Math.max(0, this.subtotal() - (parseInt(this.discount) || 0));
    },
    formatIdr(val) {
        const num = Math.round(Number(val) || 0);
        const prefix = num < 0 ? '-Rp ' : 'Rp ';
        return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(num));
    }
}">
    <!-- Left: Mobile-friendly Quick POS Form -->
    <div class="xl:col-span-2 bg-white rounded-xl border border-slate-200 p-4 sm:p-6">
        <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('pos.new_transaction') }}</h2>

        <form action="{{ route('transactions.store') }}" method="POST" class="space-y-5">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.plate_number') }} *</label>
                    <input type="text" name="plate_number" required placeholder="B 1234 XYZ"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm uppercase">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.vehicle_type') }}</label>
                    <select name="vehicle_type_id" x-model="vehicleTypeId" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="">-- {{ __('app.all') }} --</option>
                        @foreach($vehicleTypes as $vt)
                            <option value="{{ $vt->id }}">{{ $vt->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.customer') }}</label>
                    <select name="customer_id" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="">{{ __('pos.walk_in') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->plate_number ?? $customer->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.washer') }}</label>
                    <select name="washer_id" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="">-</option>
                        @foreach($washers as $washer)
                            <option value="{{ $washer->id }}">{{ $washer->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Services Selection -->
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-2">{{ __('pos.select_services') }} *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($services as $service)
                        <div @click="toggleService({{ $service->id }}, @js($service->name))"
                             :class="selected[{{ $service->id }}] ? 'border-sky-500 bg-sky-50 ring-1 ring-sky-500' : 'border-slate-200 hover:border-slate-300'"
                             class="cursor-pointer rounded-lg border p-3.5 transition flex items-center justify-between">
                            <div>
                                <div class="text-sm font-semibold text-slate-800">{{ $service->name }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $service->is_addon ? __('pos.addons') : __('pos.main_services') }}
                                </div>
                            </div>
                            <div class="text-sm font-bold text-sky-700" x-text="formatIdr(priceFor({{ $service->id }}))"></div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Selected items with qty & per-item washer -->
            <div class="space-y-2" x-show="Object.keys(selected).length > 0">
                <template x-for="(item, index) in Object.values(selected)" :key="item.id">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 rounded-lg px-3 py-2 text-sm">
                        <div class="font-medium flex-1 min-w-[140px]">
                            <span x-text="item.name"></span>
                            <span class="text-xs text-slate-500 ml-1" x-text="formatIdr(priceFor(item.id))"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="hidden" :name="`items[${index}][service_id]`" :value="item.id">
                            <select :name="`items[${index}][washer_id]`" x-model="item.washer_id" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                <option value="">{{ __('pos.washer') }}</option>
                                @foreach($washers as $washer)
                                    <option value="{{ $washer->id }}">{{ $washer->name }}</option>
                                @endforeach
                            </select>
                            <input type="number" min="1" max="50" x-model.number="item.qty" :name="`items[${index}][quantity]`"
                                   class="w-16 rounded border border-slate-300 px-2 py-1 text-sm text-center">
                        </div>
                    </div>
                </template>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-200">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.discount') }} (Rp)</label>
                    <input type="hidden" name="discount_amount" :value="discount">
                    <input type="text" inputmode="numeric" :value="discountDisplay" @input="onDiscountInput($event)" placeholder="Rp 0"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.payment_method') }}</label>
                    <select name="payment_method" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                            <option value="{{ $method }}">{{ __('pos.payment_methods.' . $method) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.payment_status') }}</label>
                    <select name="payment_status" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                        <option value="paid">{{ __('pos.payment_statuses.paid') }}</option>
                        <option value="unpaid">{{ __('pos.payment_statuses.unpaid') }}</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-between bg-slate-900 text-white rounded-xl p-4">
                <div>
                    <div class="text-xs text-slate-400">{{ __('pos.subtotal') }}: <span x-text="formatIdr(subtotal())"></span></div>
                    <div class="text-xl font-bold">{{ __('pos.total') }}: <span x-text="formatIdr(total())"></span></div>
                </div>
                <button type="submit" :disabled="Object.keys(selected).length === 0"
                        class="px-5 py-2.5 rounded-lg bg-sky-500 hover:bg-sky-600 disabled:opacity-50 font-semibold text-sm transition">
                    {{ __('app.submit') }}
                </button>
            </div>
        </form>
    </div>

    <!-- Right: Active Wash Queue -->
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('pos.queue_board') }} ({{ $activeQueue->count() }})</h2>
        <div class="space-y-3">
            @forelse($activeQueue as $tx)
                @php
                    $nextStatus = match($tx->wash_status) {
                        'waiting' => 'washing',
                        'washing' => 'ready',
                        'ready' => 'completed',
                        default => 'completed',
                    };
                @endphp
                <div class="rounded-lg border border-slate-200 p-3.5 space-y-2">
                    <div class="flex items-center justify-between">
                        <a href="{{ route('transactions.show', $tx) }}" class="font-bold text-sm text-sky-600 hover:underline">
                            {{ $tx->plate_number }}
                        </a>
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                            {{ __('pos.wash_statuses.' . $tx->wash_status) }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500">
                        {{ $tx->invoice_number }} · {{ $tx->washer?->name ?? '-' }}
                    </div>
                    <div class="text-xs text-slate-700">
                        {{ $tx->items->pluck('service_name')->implode(', ') }}
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                        <span class="text-xs font-semibold {{ $tx->payment_status === 'paid' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ __('pos.payment_statuses.' . $tx->payment_status) }} · {{ \App\Support\Currency::idr($tx->total_amount) }}
                        </span>
                        <div class="flex items-center gap-2">
                            @if($tx->payment_status === 'unpaid')
                                <form action="{{ route('transactions.pay', $tx) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="text-xs px-2 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700">
                                        {{ __('pos.mark_paid') }}
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('transactions.status', $tx) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="wash_status" value="{{ $nextStatus }}">
                                <button type="submit" class="text-xs px-2 py-1 rounded bg-sky-600 text-white hover:bg-sky-700">
                                    &rarr; {{ __('pos.wash_statuses.' . $nextStatus) }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('app.no_data') }}</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
