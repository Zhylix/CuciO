@extends('layouts.app')

@section('title', __('pos.title'))

@section('content')
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6" x-data="{
    vehicleTypeId: @js(old('vehicle_type_id', '')),
    customerId: @js(old('customer_id', '')),
    plateNumber: @js(old('plate_number', '')),
    saveAsCustomer: @js((bool) old('save_as_customer', false)),
    customersMap: @js($customersJson),
    vehiclePriceMap: @js($vehiclePriceMap ?? []),
    priceMap: @js($priceMap),
    selected: {},
    discount: 0,
    discountDisplay: '',
    onCustomerChange() {
        if (!this.customerId) {
            return;
        }
        const found = this.customersMap.find(c => String(c.id) === String(this.customerId));
        if (!found) return;
        if (found.plate_number) {
            this.plateNumber = found.plate_number;
        }
        if (found.vehicle_type_id) {
            this.vehicleTypeId = String(found.vehicle_type_id);
        }
        this.saveAsCustomer = false;
    },
    onDiscountInput(e) {
        const digits = e.target.value.replace(/\D/g, '');
        this.discount = digits ? Number(digits) : 0;
        this.discountDisplay = digits ? this.formatIdr(this.discount) : '';
    },
    vehiclePrice() {
        if (!this.vehicleTypeId || !this.vehiclePriceMap) return 0;
        return Number(this.vehiclePriceMap[this.vehicleTypeId] || 0);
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
        return this.vehiclePrice() + Object.values(this.selected).reduce((sum, item) => sum + (this.priceFor(item.id) * item.qty), 0);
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
    <!-- Left: Touch-friendly Quick POS Form -->
    <x-card :title="__('pos.new_transaction')" class="xl:col-span-2">
        <form action="{{ route('transactions.store') }}" method="POST" class="space-y-5">
            @csrf
            <input type="hidden" name="_idempotency_key" value="{{ $idempotencyKey ?? \Illuminate\Support\Str::uuid()->toString() }}">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input
                    name="plate_number"
                    :label="__('pos.plate_number')"
                    x-model="plateNumber"
                    required
                    placeholder="B 1234 XYZ"
                    pattern="[A-Za-z]{1,2}\s?[0-9]{1,4}\s?[A-Za-z]{0,3}"
                    maxlength="15"
                    autocapitalize="characters"
                    class="uppercase font-mono font-semibold py-2.5"
                />

                <x-select name="vehicle_type_id" :label="__('pos.vehicle_type')" x-model="vehicleTypeId" class="py-2.5">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}">
                            {{ $vt->name }}@if((int) $vt->price > 0) — {{ \App\Support\Currency::idr($vt->price) }}@endif
                        </option>
                    @endforeach
                </x-select>

                <div>
                    <x-select name="customer_id" :label="__('pos.customer')" x-model="customerId" @change="onCustomerChange()" class="py-2.5">
                        <option value="">{{ __('pos.walk_in') }}</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->plate_number ?? $customer->phone }})</option>
                        @endforeach
                    </x-select>
                    @if($customers->isEmpty())
                        <p class="text-xs text-slate-500 mt-1.5">
                            {{ __('pos.no_customers_yet') }}
                            @can('customers.manage')
                                <a href="{{ route('customers.index') }}" class="text-brand-700 hover:text-brand-800 hover:underline font-semibold">{{ __('pos.add_first_customer') }}</a>
                            @endcan
                        </p>
                    @endif
                    <div x-show="!customerId" class="mt-2.5 space-y-2">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                            <input type="checkbox" name="save_as_customer" value="1" x-model="saveAsCustomer" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            <span>{{ __('pos.save_as_regular_customer') }}</span>
                        </label>
                        <div x-show="saveAsCustomer" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <x-input name="customer_name" :value="old('customer_name')" :placeholder="__('app.name')" class="py-2 sm:py-1.5 text-base sm:text-xs" />
                            <x-input name="customer_phone" type="tel" inputmode="tel" :value="old('customer_phone')" :placeholder="__('app.phone')" class="py-2 sm:py-1.5 text-base sm:text-xs" />
                        </div>
                    </div>
                </div>

                <x-select name="washer_id" :label="__('pos.washer')" class="py-2.5">
                    <option value="">-</option>
                    @foreach($washers as $washer)
                        <option value="{{ $washer->id }}">{{ $washer->name }}</option>
                    @endforeach
                </x-select>

                <x-input
                    name="transaction_at"
                    type="datetime-local"
                    step="1"
                    :label="__('pos.transaction_at')"
                    :value="old('transaction_at', now(config('app.display_timezone', 'Asia/Jakarta'))->format('Y-m-d\TH:i:s'))"
                    :hint="__('pos.transaction_at_hint')"
                    wrapperClass="sm:col-span-2"
                    required
                    class="py-2.5 tabular-nums"
                />
            </div>

            <!-- Services Selection -->
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-2">{{ __('pos.select_services') }} <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($services as $service)
                        <div @click="toggleService({{ $service->id }}, @js($service->name))"
                             :class="selected[{{ $service->id }}] ? 'border-brand-500 bg-brand-50/70 ring-2 ring-brand-500/30' : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50/60'"
                             class="cursor-pointer rounded-xl border p-3.5 min-h-[64px] transition flex items-center justify-between gap-3 select-none">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-image-thumb :src="$service->image_url" :alt="$service->name" size="h-12 w-12" />
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-slate-900 truncate">{{ $service->name }}</div>
                                    <div class="text-xs text-slate-500">
                                        {{ $service->is_addon ? __('pos.addons') : __('pos.main_services') }}
                                    </div>
                                </div>
                            </div>
                            <div class="text-sm font-bold text-brand-700 tabular-nums shrink-0">
                                <span x-show="priceFor({{ $service->id }}) > 0" x-text="formatIdr(priceFor({{ $service->id }}))"></span>
                                <span x-show="priceFor({{ $service->id }}) === 0" class="text-xs font-medium text-slate-500">{{ __('pos.included_in_vehicle_type') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Selected items with qty & per-item washer -->
            <div class="space-y-2" x-show="Object.keys(selected).length > 0" x-cloak>
                <template x-for="(item, index) in Object.values(selected)" :key="item.id">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 border border-slate-200/70 rounded-lg px-3 py-2 text-sm">
                        <div class="font-medium text-slate-800 w-full sm:w-auto sm:flex-1 sm:min-w-[140px]">
                            <span x-text="item.name"></span>
                            <span class="text-xs text-slate-500 ml-1 tabular-nums" x-text="formatIdr(priceFor(item.id))"></span>
                        </div>
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full sm:w-auto">
                            <input type="hidden" :name="`items[${index}][service_id]`" :value="item.id">
                            <select :name="`items[${index}][washer_id]`" x-model="item.washer_id"
                                    class="flex-1 sm:flex-initial min-h-[44px] sm:min-h-0 rounded-lg border border-slate-300 bg-white px-2.5 py-2 sm:py-1.5 text-base sm:text-xs focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                                <option value="">{{ __('pos.washer') }}</option>
                                @foreach($washers as $washer)
                                    <option value="{{ $washer->id }}">{{ $washer->name }}</option>
                                @endforeach
                            </select>
                            <input type="number" inputmode="numeric" min="1" max="50" x-model.number="item.qty" :name="`items[${index}][quantity]`"
                                   class="w-20 sm:w-16 min-h-[44px] sm:min-h-0 rounded-lg border border-slate-300 bg-white px-2 py-2 sm:py-1.5 text-base sm:text-sm text-center tabular-nums focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                        </div>
                    </div>
                </template>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-200">
                <div>
                    <input type="hidden" name="discount_amount" :value="discount">
                    <x-input
                        type="text"
                        inputmode="numeric"
                        :label="__('pos.discount') . ' (Rp)'"
                        :value="''"
                        x-bind:value="discountDisplay"
                        @input="onDiscountInput($event)"
                        placeholder="Rp 0"
                        class="py-2.5 tabular-nums"
                    />
                    @error('discount_amount')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <x-select name="payment_method" :label="__('pos.payment_method')" class="py-2.5">
                    @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                        <option value="{{ $method }}">{{ __('pos.payment_methods.' . $method) }}</option>
                    @endforeach
                </x-select>

                <x-select name="payment_status" :label="__('pos.payment_status')" class="py-2.5">
                    <option value="paid">{{ __('pos.payment_statuses.paid') }}</option>
                    <option value="unpaid">{{ __('pos.payment_statuses.unpaid') }}</option>
                </x-select>
            </div>

            <div x-show="discount > 0" x-cloak>
                <x-input
                    name="discount_reason"
                    label="Alasan Diskon (Wajib jika diskon > Rp 0, min. 5 karakter)"
                    :value="old('discount_reason')"
                    x-bind:required="discount > 0"
                    placeholder="Contoh: Promo pelanggan tetap / kompensasi komplain"
                    class="py-2"
                />
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-900 text-white rounded-xl p-4 shadow-xs">
                <div class="tabular-nums">
                    <div x-show="vehiclePrice() > 0" x-cloak class="text-xs text-slate-300">{{ __('pos.base_wash_price') }}: <span x-text="formatIdr(vehiclePrice())"></span></div>
                    <div class="text-xs text-slate-400">{{ __('pos.subtotal') }}: <span x-text="formatIdr(subtotal())"></span></div>
                    <div class="text-xl font-bold tracking-tight mt-0.5">{{ __('pos.total') }}: <span x-text="formatIdr(total())"></span></div>
                </div>
                <x-button type="submit" variant="primary" size="lg" x-bind:disabled="Object.keys(selected).length === 0 && vehiclePrice() <= 0" class="w-full sm:w-auto min-h-[48px]">
                    {{ __('app.submit') }}
                </x-button>
            </div>
        </form>
    </x-card>

    <!-- Right: Active Wash Queue -->
    <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs p-5"
         x-data="{
            confirmModal: {
                open: false,
                plate: '',
                invoice: '',
                amount: '',
                payUrl: '',
                statusUrl: '',
                canOverride: false,
                showOverride: false,
                reason: ''
            },
            openUnpaidModal(payload) {
                this.confirmModal = {
                    open: true,
                    plate: payload.plate,
                    invoice: payload.invoice,
                    amount: payload.amount,
                    payUrl: payload.payUrl,
                    statusUrl: payload.statusUrl,
                    canOverride: payload.canOverride,
                    showOverride: false,
                    reason: ''
                };
            }
         }">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <h2 class="text-sm font-semibold text-slate-900">{{ __('pos.queue_board') }}</h2>
            <x-badge variant="brand" size="sm" class="tabular-nums">{{ $activeQueue->count() }}</x-badge>
        </div>

        <div class="space-y-3">
            @forelse($activeQueue as $tx)
                @php
                    $nextStatus = match($tx->wash_status) {
                        'waiting' => 'washing',
                        'washing' => 'ready',
                        'ready' => 'completed',
                        default => 'completed',
                    };
                    $washVariant = match($tx->wash_status) {
                        'waiting' => 'neutral',
                        'washing' => 'info',
                        'ready' => 'brand',
                        'completed' => 'success',
                        default => 'neutral',
                    };
                    $isCompletedUnpaid = $tx->wash_status === 'completed' && $tx->payment_status === 'unpaid';
                    $requiresPaymentModal = $nextStatus === 'completed' && $tx->payment_status === 'unpaid';
                    $formattedTotal = \App\Support\Currency::idr($tx->total_amount);
                @endphp
                <div class="rounded-xl border {{ $isCompletedUnpaid ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white' }} p-3.5 space-y-2.5 transition">
                    <div class="flex items-center justify-between gap-2">
                        <a href="{{ route('transactions.show', $tx) }}" class="font-bold font-mono text-sm text-brand-700 hover:text-brand-800 hover:underline">
                            {{ $tx->plate_number }}
                        </a>
                        <div class="flex items-center gap-1.5">
                            @if($isCompletedUnpaid)
                                <x-badge variant="danger" size="sm">
                                    {{ __('pos.unpaid_completed_badge') }}
                                </x-badge>
                            @endif
                            <x-badge :variant="$washVariant" size="sm" dot>
                                {{ __('pos.wash_statuses.' . $tx->wash_status) }}
                            </x-badge>
                        </div>
                    </div>
                    <div class="text-xs text-slate-500 font-mono">
                        {{ $tx->invoice_number }} <span class="font-sans">· {{ $tx->washer?->name ?? '-' }}</span>
                    </div>
                    <div class="text-xs text-slate-500 tabular-nums">
                        @wib($tx->transaction_at, 'Y-m-d H:i:s') WIB
                    </div>
                    <div class="text-xs text-slate-700">
                        {{ $tx->items->pluck('service_name')->implode(', ') }}
                    </div>
                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-slate-100">
                        <span class="text-xs font-semibold tabular-nums {{ $tx->payment_status === 'paid' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ __('pos.payment_statuses.' . $tx->payment_status) }} · {{ $formattedTotal }}
                        </span>
                        <div class="flex items-center gap-1.5">
                            @if($tx->payment_status === 'unpaid')
                                <form action="{{ route('transactions.pay', $tx) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="min-h-[44px] sm:min-h-0 text-xs font-semibold px-3 py-2 sm:px-2.5 sm:py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 active:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500 transition cursor-pointer">
                                        {{ __('pos.mark_paid') }}
                                    </button>
                                </form>
                            @endif
                            @if($tx->wash_status !== 'completed')
                                @if($requiresPaymentModal)
                                    <x-button type="button"
                                              variant="primary"
                                              size="xs"
                                              class="py-1.5"
                                              @click="openUnpaidModal({
                                                  plate: @js($tx->plate_number),
                                                  invoice: @js($tx->invoice_number),
                                                  amount: @js($formattedTotal),
                                                  payUrl: @js(route('transactions.pay', $tx)),
                                                  statusUrl: @js(route('transactions.status', $tx)),
                                                  canOverride: @js(auth()->user()->can('completeUnpaid', $tx))
                                              })">
                                        &rarr; {{ __('pos.wash_statuses.' . $nextStatus) }}
                                    </x-button>
                                @else
                                    <form action="{{ route('transactions.status', $tx) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="wash_status" value="{{ $nextStatus }}">
                                        <x-button type="submit" variant="primary" size="xs" class="py-1.5">
                                            &rarr; {{ __('pos.wash_statuses.' . $nextStatus) }}
                                        </x-button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-empty-state icon="truck" :title="__('app.no_data')" />
            @endforelse
        </div>

        <!-- Unpaid Completion Confirmation Modal -->
        <div x-show="confirmModal.open"
             x-cloak
             x-transition.opacity.duration.150ms
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 backdrop-blur-xs p-0 sm:p-4"
             @keydown.escape.window="confirmModal.open = false">
            <div class="bg-white rounded-t-2xl sm:rounded-2xl border border-slate-200 sm:max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl max-h-[90dvh] overflow-y-auto safe-bottom-bar" @click.outside="confirmModal.open = false">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ __('pos.unpaid_completion_modal_title') }}</h3>
                        <p class="text-xs text-slate-500 mt-0.5 font-mono"><span x-text="confirmModal.plate"></span> · <span x-text="confirmModal.invoice"></span></p>
                    </div>
                    <button type="button" @click="confirmModal.open = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer" aria-label="Close">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <p class="text-sm text-slate-700">
                    {{ str_replace(':amount', '', __('pos.unpaid_completion_modal_body')) }}
                    <span class="font-bold text-rose-600 tabular-nums" x-text="confirmModal.amount"></span>
                </p>

                <div class="flex flex-wrap items-center gap-2 pt-2">
                    <form :action="confirmModal.payUrl" method="POST" class="flex-1">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition cursor-pointer">
                            {{ __('pos.pay_now') }}
                        </button>
                    </form>

                    <template x-if="confirmModal.canOverride && !confirmModal.showOverride">
                        <button type="button"
                                @click="confirmModal.showOverride = true"
                                class="px-4 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-sm font-medium transition cursor-pointer">
                            {{ __('pos.complete_without_pay') }}
                        </button>
                    </template>

                    <x-button type="button" variant="secondary" size="md" @click="confirmModal.open = false">
                        {{ __('app.cancel') }}
                    </x-button>
                </div>

                <template x-if="confirmModal.canOverride && confirmModal.showOverride">
                    <form :action="confirmModal.statusUrl" method="POST" class="pt-3 border-t border-slate-200 space-y-3">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="wash_status" value="completed">
                        <input type="hidden" name="allow_unpaid_completion" value="1">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.override_reason_label') }}</label>
                            <textarea name="reason" x-model="confirmModal.reason" rows="2" required
                                      placeholder="{{ __('pos.override_reason_placeholder') }}"
                                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500/20 focus:border-amber-500"></textarea>
                        </div>
                        <x-button type="submit" variant="warning" size="md" class="w-full">
                            {{ __('pos.confirm_complete_without_pay') }}
                        </x-button>
                    </form>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
