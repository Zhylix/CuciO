@extends('layouts.app')

@section('title', __('pos.title'))

@section('content')
@php
    $initialCustomAddons = collect(old('custom_addons', []))->values()->map(function ($row, $idx): array {
        $price = \App\Support\Currency::parseIdr($row['price'] ?? 0) ?? 0;

        return [
            'id' => $idx + 1,
            'type' => ($row['type'] ?? 'addon') === 'deduction' ? 'deduction' : 'addon',
            'name' => is_string($row['name'] ?? null) ? $row['name'] : '',
            'price' => $price,
            'priceDisplay' => $price > 0 ? \App\Support\Currency::idr($price) : '',
            'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
        ];
    })->all();
@endphp
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6" x-data="{
    vehicleTypeId: @js(old('vehicle_type_id', '')),
    customerId: @js(old('customer_id', '')),
    saveAsCustomer: @js((bool) old('save_as_customer', false)),
    customersMap: @js($customersJson),
    vehiclePriceMap: @js($vehiclePriceMap ?? []),
    addonPresets: @js($addonPresets ?? []),
    addons: @js($initialCustomAddons),
    nextAddonId: {{ count($initialCustomAddons) + 1 }},
    discount: {{ (int) (\App\Support\Currency::parseIdr(old('discount_amount', 0)) ?? 0) }},
    discountDisplay: @js((int) (\App\Support\Currency::parseIdr(old('discount_amount', 0)) ?? 0) > 0 ? \App\Support\Currency::idr((int) \App\Support\Currency::parseIdr(old('discount_amount', 0))) : ''),
    onCustomerChange() {
        if (!this.customerId) {
            return;
        }
        const found = this.customersMap.find(c => String(c.id) === String(this.customerId));
        if (!found) return;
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
    addAddon(name = '', price = 0, type = 'addon') {
        const numPrice = Math.max(0, Math.round(Number(price) || 0));
        this.addons.push({
            id: this.nextAddonId++,
            type: type === 'deduction' ? 'deduction' : 'addon',
            name: name,
            price: numPrice,
            priceDisplay: numPrice > 0 ? this.formatIdr(numPrice) : '',
            quantity: 1,
        });
    },
    addPresetAddon(preset) {
        let resolved = Number(preset.price || 0);
        if (this.vehicleTypeId && preset.by_vehicle && preset.by_vehicle[this.vehicleTypeId]) {
            resolved = Number(preset.by_vehicle[this.vehicleTypeId]);
        }
        this.addAddon(preset.name, resolved, 'addon');
    },
    removeAddon(index) {
        this.addons.splice(index, 1);
    },
    onAddonPriceInput(index, e) {
        const digits = e.target.value.replace(/\D/g, '');
        const num = digits ? Number(digits) : 0;
        this.addons[index].price = num;
        this.addons[index].priceDisplay = digits ? this.formatIdr(num) : '';
    },
    addonsTotal() {
        return this.addons
            .filter(item => item.type !== 'deduction')
            .reduce((sum, item) => {
                const p = Math.max(0, Number(item.price) || 0);
                const q = Math.max(1, parseInt(item.quantity) || 1);
                return sum + (p * q);
            }, 0);
    },
    deductionsTotal() {
        return this.addons
            .filter(item => item.type === 'deduction')
            .reduce((sum, item) => {
                const p = Math.max(0, Number(item.price) || 0);
                const q = Math.max(1, parseInt(item.quantity) || 1);
                return sum + (p * q);
            }, 0);
    },
    vehiclePrice() {
        if (!this.vehicleTypeId || !this.vehiclePriceMap) return 0;
        return Number(this.vehiclePriceMap[this.vehicleTypeId] || 0);
    },
    grossSubtotal() {
        return this.vehiclePrice() + this.addonsTotal();
    },
    deductionExceedsGross() {
        return this.deductionsTotal() > this.grossSubtotal();
    },
    subtotal() {
        return Math.max(0, this.grossSubtotal() - this.deductionsTotal());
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
                <x-select name="vehicle_type_id" :label="__('pos.vehicle_type')" x-model="vehicleTypeId" x-bind:required="addonsTotal() <= 0" class="py-2.5">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}">
                            {{ $vt->name }}@if((int) $vt->price > 0) — {{ \App\Support\Currency::idr($vt->price) }}@endif
                        </option>
                    @endforeach
                </x-select>

                <x-input
                    name="transaction_at"
                    type="date"
                    :label="__('pos.transaction_at')"
                    :value="old('transaction_at', now(config('app.display_timezone', 'Asia/Jakarta'))->toDateString())"
                    :hint="__('pos.transaction_at_hint')"
                    required
                    class="py-2.5 tabular-nums"
                />

                <x-select name="washer_id" :label="__('pos.washer')" class="py-2.5">
                    <option value="">-</option>
                    @foreach($washers as $washer)
                        <option value="{{ $washer->id }}">{{ $washer->name }}</option>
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
            </div>

            <!-- Custom Add-ons & Service Deductions Section -->
            <div class="pt-4 border-t border-slate-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">{{ __('pos.addons_and_deductions') }}</h3>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                @click="addAddon('', 0, 'addon')"
                                class="min-h-[40px] sm:min-h-0 inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 sm:py-1.5 rounded-lg border border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 active:bg-brand-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition cursor-pointer">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>{{ __('pos.add_addon') }}</span>
                        </button>
                        <button type="button"
                                @click="addAddon('', 0, 'deduction')"
                                class="min-h-[40px] sm:min-h-0 inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 sm:py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 active:bg-rose-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 transition cursor-pointer">
                            <span class="font-bold text-sm leading-none">&minus;</span>
                            <span>{{ __('pos.add_deduction') }}</span>
                        </button>
                    </div>
                </div>

                @if(! empty($addonPresets))
                    <div class="space-y-1.5">
                        <p class="text-xs text-slate-500">{{ __('pos.addon_quick_picks') }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="preset in addonPresets" :key="preset.id">
                                <button type="button"
                                        @click="addPresetAddon(preset)"
                                        class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 transition cursor-pointer">
                                    <x-icon name="plus" class="w-3.5 h-3.5" />
                                    <span x-text="preset.name"></span>
                                    <span class="text-slate-400">·</span>
                                    <span class="tabular-nums font-semibold" x-text="formatIdr((vehicleTypeId && preset.by_vehicle && preset.by_vehicle[vehicleTypeId]) ? preset.by_vehicle[vehicleTypeId] : preset.price)"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                @endif

                <div x-show="addons.length === 0" class="rounded-lg border border-dashed border-slate-200 bg-slate-50/60 px-3.5 py-3 text-xs text-slate-500">
                    {{ __('pos.addon_empty_hint') }}
                </div>

                <div x-show="addons.length > 0" x-cloak class="space-y-2.5">
                    <template x-for="(addon, index) in addons" :key="addon.id">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end rounded-xl border p-3"
                             :class="addon.type === 'deduction' ? 'border-rose-200 bg-rose-50/50' : 'border-slate-200 bg-slate-50/70'">
                            <input type="hidden" :name="'custom_addons[' + index + '][type]'" :value="addon.type">
                            <div class="sm:col-span-5">
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <label class="block text-xs font-medium"
                                           :class="addon.type === 'deduction' ? 'text-rose-800' : 'text-slate-700'"
                                           x-text="addon.type === 'deduction' ? @js(__('pos.deduction_name')) : @js(__('pos.addon_name'))"></label>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold"
                                          :class="addon.type === 'deduction' ? 'bg-rose-100 text-rose-700' : 'bg-brand-100 text-brand-700'"
                                          x-text="addon.type === 'deduction' ? '− ' + @js(__('pos.deduction_badge')) : '+ Add-on'"></span>
                                </div>
                                <input type="text"
                                       :name="'custom_addons[' + index + '][name]'"
                                       x-model="addon.name"
                                       maxlength="150"
                                       required
                                       :placeholder="addon.type === 'deduction' ? @js(__('pos.deduction_name_placeholder')) : @js(__('pos.addon_name_placeholder'))"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-medium mb-1"
                                       :class="addon.type === 'deduction' ? 'text-rose-800' : 'text-slate-700'"
                                       x-text="addon.type === 'deduction' ? @js(__('pos.deduction_price')) : @js(__('pos.addon_price'))"></label>
                                <input type="hidden" :name="'custom_addons[' + index + '][price]'" :value="addon.price">
                                <input type="text"
                                       inputmode="numeric"
                                       :value="addon.priceDisplay"
                                       @input="onAddonPriceInput(index, $event)"
                                       required
                                       :placeholder="addon.type === 'deduction' ? @js(__('pos.deduction_price_placeholder')) : @js(__('pos.addon_price_placeholder'))"
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-medium text-slate-700 mb-1">{{ __('pos.quantity') }}</label>
                                <input type="number"
                                       :name="'custom_addons[' + index + '][quantity]'"
                                       x-model.number="addon.quantity"
                                       min="1"
                                       max="50"
                                       required
                                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm tabular-nums text-slate-900 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                            </div>
                            <div class="sm:col-span-1 flex items-center justify-between sm:justify-end gap-2">
                                <span class="sm:hidden text-xs font-semibold tabular-nums"
                                      :class="addon.type === 'deduction' ? 'text-rose-700' : 'text-slate-700'"
                                      x-text="(addon.type === 'deduction' ? '-' : '+') + formatIdr((Number(addon.price) || 0) * Math.max(1, parseInt(addon.quantity) || 1))"></span>
                                <button type="button"
                                        @click="removeAddon(index)"
                                        aria-label="{{ __('app.delete') }}"
                                        class="min-h-[38px] min-w-[38px] inline-flex items-center justify-center rounded-lg border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                    <x-icon name="trash" class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <p x-show="deductionExceedsGross()" x-cloak class="text-xs font-medium text-rose-600">
                    {{ __('pos.deduction_exceeds_total') }}
                </p>

                @if($errors->has('custom_addons') || $errors->has('custom_addons.*'))
                    <p class="text-xs text-rose-600">{{ $errors->first('custom_addons') ?: $errors->first('custom_addons.*') }}</p>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-200">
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
                    <div x-show="addonsTotal() > 0" x-cloak class="text-xs text-brand-300">{{ __('pos.addons') }}: <span x-text="'+' + formatIdr(addonsTotal())"></span></div>
                    <div x-show="deductionsTotal() > 0" x-cloak class="text-xs text-rose-300">{{ __('pos.deductions') }}: <span x-text="'-' + formatIdr(deductionsTotal())"></span></div>
                    <div class="text-xs text-slate-400">{{ __('pos.subtotal') }}: <span x-text="formatIdr(subtotal())"></span></div>
                    <div class="text-xl font-bold tracking-tight mt-0.5">{{ __('pos.total') }}: <span x-text="formatIdr(total())"></span></div>
                </div>
                <x-button type="submit" variant="primary" size="lg" x-bind:disabled="grossSubtotal() <= 0 || deductionExceedsGross()" class="w-full sm:w-auto min-h-[48px]">
                    {{ __('app.submit') }}
                </x-button>
            </div>
        </form>
    </x-card>

    <!-- Right: Active Wash Queue -->
    <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs p-5"
         x-data="{
            addonPresets: @js($addonPresets ?? []),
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
            deleteModal: {
                open: false,
                plate: '',
                invoice: '',
                amount: '',
                deleteUrl: '',
                reason: ''
            },
            addonModal: {
                open: false,
                type: 'addon',
                plate: '',
                invoice: '',
                currentTotal: 0,
                isPaid: false,
                vehicleTypeId: '',
                actionUrl: '',
                name: '',
                price: 0,
                priceDisplay: '',
                quantity: 1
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
            },
            openDeleteModal(payload) {
                this.deleteModal = {
                    open: true,
                    plate: payload.plate,
                    invoice: payload.invoice,
                    amount: payload.amount,
                    deleteUrl: payload.deleteUrl,
                    reason: ''
                };
            },
            openAddonModal(payload) {
                this.addonModal = {
                    open: true,
                    type: payload.type === 'deduction' ? 'deduction' : 'addon',
                    plate: payload.plate,
                    invoice: payload.invoice,
                    currentTotal: Number(payload.currentTotal || 0),
                    isPaid: Boolean(payload.isPaid),
                    vehicleTypeId: payload.vehicleTypeId ? String(payload.vehicleTypeId) : '',
                    actionUrl: payload.actionUrl,
                    name: '',
                    price: 0,
                    priceDisplay: '',
                    quantity: 1
                };
            },
            applyQueuePreset(preset) {
                let resolved = Number(preset.price || 0);
                if (this.addonModal.vehicleTypeId && preset.by_vehicle && preset.by_vehicle[this.addonModal.vehicleTypeId]) {
                    resolved = Number(preset.by_vehicle[this.addonModal.vehicleTypeId]);
                }
                this.addonModal.type = 'addon';
                this.addonModal.name = preset.name;
                this.addonModal.price = resolved;
                this.addonModal.priceDisplay = resolved > 0 ? this.formatIdr(resolved) : '';
            },
            onQueueAddonPriceInput(e) {
                const digits = e.target.value.replace(/\D/g, '');
                const num = digits ? Number(digits) : 0;
                this.addonModal.price = num;
                this.addonModal.priceDisplay = digits ? this.formatIdr(num) : '';
            },
            queueAddonSubtotal() {
                const p = Math.max(0, Number(this.addonModal.price) || 0);
                const q = Math.max(1, parseInt(this.addonModal.quantity) || 1);
                return p * q;
            },
            queueDeductionInvalid() {
                return this.addonModal.type === 'deduction' && this.queueAddonSubtotal() > this.addonModal.currentTotal;
            },
            queueNewTotal() {
                const delta = this.queueAddonSubtotal();
                return this.addonModal.type === 'deduction'
                    ? Math.max(0, this.addonModal.currentTotal - delta)
                    : this.addonModal.currentTotal + delta;
            },
            formatIdr(val) {
                const num = Math.round(Number(val) || 0);
                const prefix = num < 0 ? '-Rp ' : 'Rp ';
                return prefix + new Intl.NumberFormat('id-ID').format(Math.abs(num));
            }
         }">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
            <h2 class="text-sm font-semibold text-slate-900">{{ __('pos.queue_board') }}</h2>
            <x-badge variant="brand" size="sm" class="tabular-nums">{{ $activeQueue->count() }}</x-badge>
        </div>

        <div class="space-y-3">
            @forelse($activeQueue as $tx)
                @php
                    $washVariant = match($tx->wash_status) {
                        'waiting' => 'neutral',
                        'washing' => 'info',
                        'ready' => 'brand',
                        'completed' => 'success',
                        default => 'neutral',
                    };
                    $txDisplayName = $tx->plate_number && $tx->plate_number !== '-'
                        ? $tx->plate_number
                        : ($tx->vehicleType?->name ?? $tx->invoice_number);
                    $isCompletedUnpaid = $tx->wash_status === 'completed' && $tx->payment_status === 'unpaid';
                    $requiresPaymentModal = $tx->payment_status === 'unpaid';
                    $formattedTotal = \App\Support\Currency::idr($tx->total_amount);
                @endphp
                <div class="rounded-xl border {{ $isCompletedUnpaid ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-white' }} p-3.5 space-y-2.5 transition">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-md bg-slate-900 px-1.5 font-mono text-xs font-bold text-white tabular-nums shrink-0"
                                  aria-label="{{ __('pos.queue_number') }} {{ $loop->iteration }}">
                                #{{ $loop->iteration }}
                            </span>
                            <a href="{{ route('transactions.show', $tx) }}" class="font-bold font-mono text-sm text-brand-700 hover:text-brand-800 hover:underline truncate">
                                {{ $txDisplayName }}
                            </a>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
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
                        {{ \App\Support\DateTimeHelper::formatCalendarDate($tx->transaction_at) }}
                    </div>
                    <div class="text-xs text-slate-700 space-y-0.5">
                        @php
                            $positiveQueueItems = $tx->items->where('is_deduction', false);
                            $deductionQueueItems = $tx->items->where('is_deduction', true);
                        @endphp
                        <div>
                            {{ $positiveQueueItems->map(fn ($item) => $item->quantity > 1 ? "{$item->service_name} (x{$item->quantity})" : $item->service_name)->implode(', ') }}
                        </div>
                        @if($deductionQueueItems->isNotEmpty())
                            <div class="text-rose-600 font-medium">
                                {{ $deductionQueueItems->map(fn ($item) => '− ' . $item->service_name . ' (' . \App\Support\Currency::idr($item->subtotal) . ')')->implode(', ') }}
                            </div>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-slate-100">
                        <span class="text-xs font-semibold tabular-nums {{ $tx->payment_status === 'paid' ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ __('pos.payment_statuses.' . $tx->payment_status) }} · {{ $formattedTotal }}
                        </span>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @can('update', $tx)
                                @if(! ($tx->wash_status === 'completed' && $tx->payment_status === 'paid'))
                                    <button type="button"
                                            @click="openAddonModal({
                                                type: 'addon',
                                                plate: @js($tx->plate_number && $tx->plate_number !== '-' ? $tx->plate_number : ($tx->vehicleType?->name ?? $tx->invoice_number)),
                                                invoice: @js($tx->invoice_number),
                                                currentTotal: @js((int) $tx->total_amount),
                                                isPaid: @js($tx->payment_status === 'paid'),
                                                vehicleTypeId: @js($tx->vehicle_type_id),
                                                actionUrl: @js(route('transactions.addons.store', $tx))
                                            })"
                                            title="{{ __('pos.add_addon') }}"
                                            aria-label="{{ __('pos.add_addon') }}"
                                            class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-2 sm:px-2 sm:py-1.5 rounded-lg border border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 active:bg-brand-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition cursor-pointer">
                                        <x-icon name="plus" class="w-3.5 h-3.5" />
                                        <span>Add-on</span>
                                    </button>
                                    <button type="button"
                                            @click="openAddonModal({
                                                type: 'deduction',
                                                plate: @js($tx->plate_number && $tx->plate_number !== '-' ? $tx->plate_number : ($tx->vehicleType?->name ?? $tx->invoice_number)),
                                                invoice: @js($tx->invoice_number),
                                                currentTotal: @js((int) $tx->total_amount),
                                                isPaid: @js($tx->payment_status === 'paid'),
                                                vehicleTypeId: @js($tx->vehicle_type_id),
                                                actionUrl: @js(route('transactions.addons.store', $tx))
                                            })"
                                            title="{{ __('pos.add_deduction') }}"
                                            aria-label="{{ __('pos.add_deduction') }}"
                                            class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-2 sm:px-2 sm:py-1.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100 active:bg-amber-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 transition cursor-pointer">
                                        <span class="font-bold leading-none">&minus;</span>
                                        <span>Potongan</span>
                                    </button>
                                @endif
                            @endcan
                            @can('delete', $tx)
                                <button type="button"
                                        @click="openDeleteModal({
                                            plate: @js($tx->plate_number && $tx->plate_number !== '-' ? $tx->plate_number : ($tx->vehicleType?->name ?? $tx->invoice_number)),
                                            invoice: @js($tx->invoice_number),
                                            amount: @js($formattedTotal),
                                            deleteUrl: @js(route('transactions.destroy', $tx))
                                        })"
                                        title="{{ __('pos.delete_queue') }}"
                                        aria-label="{{ __('pos.delete_queue') }}"
                                        class="min-h-[44px] sm:min-h-0 inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-2 sm:px-2 sm:py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 active:bg-rose-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 transition cursor-pointer">
                                    <x-icon name="trash" class="w-3.5 h-3.5" />
                                    <span>{{ __('app.delete') }}</span>
                                </button>
                            @endcan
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
                                                  plate: @js($txDisplayName),
                                                  invoice: @js($tx->invoice_number),
                                                  amount: @js($formattedTotal),
                                                  payUrl: @js(route('transactions.pay', $tx)),
                                                  statusUrl: @js(route('transactions.status', $tx)),
                                                  canOverride: @js(auth()->user()->can('completeUnpaid', $tx))
                                              })">
                                        {{ __('pos.wash_statuses.completed') }}
                                    </x-button>
                                @else
                                    <form action="{{ route('transactions.status', $tx) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="wash_status" value="completed">
                                        <x-button type="submit" variant="primary" size="xs" class="py-1.5">
                                            {{ __('pos.wash_statuses.completed') }}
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

        <!-- Delete Queue Confirmation Modal -->
        <div x-show="deleteModal.open"
             x-cloak
             x-transition.opacity.duration.150ms
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 backdrop-blur-xs p-0 sm:p-4"
             @keydown.escape.window="deleteModal.open = false">
            <div class="bg-white rounded-t-2xl sm:rounded-2xl border border-slate-200 sm:max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl max-h-[90dvh] overflow-y-auto safe-bottom-bar" @click.outside="deleteModal.open = false">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="h-10 w-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <x-icon name="trash" class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-slate-900">{{ __('pos.delete_queue_modal_title') }}</h3>
                            <p class="text-xs text-slate-500 mt-0.5 font-mono truncate">
                                <span x-text="deleteModal.plate"></span> · <span x-text="deleteModal.invoice"></span> · <span x-text="deleteModal.amount"></span>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="deleteModal.open = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer" aria-label="Close">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <p class="text-sm text-slate-600">
                    {{ __('pos.delete_queue_modal_body') }}
                </p>

                <form :action="deleteModal.deleteUrl" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_to" value="pos">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.delete_queue_reason_label') }}</label>
                        <textarea name="reason"
                                  x-model="deleteModal.reason"
                                  rows="2"
                                  minlength="5"
                                  maxlength="500"
                                  required
                                  placeholder="{{ __('pos.delete_queue_reason_placeholder') }}"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500"></textarea>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 pt-1">
                        <x-button type="button" variant="secondary" size="md" class="w-full sm:w-auto" @click="deleteModal.open = false">
                            {{ __('app.cancel') }}
                        </x-button>
                        <x-button type="submit" variant="danger" size="md" class="w-full sm:w-auto" x-bind:disabled="deleteModal.reason.trim().length < 5">
                            {{ __('pos.confirm_delete_queue') }}
                        </x-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Add Custom Add-on / Service Deduction to Queue Modal -->
        <div x-show="addonModal.open"
             x-cloak
             x-transition.opacity.duration.150ms
             class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 backdrop-blur-xs p-0 sm:p-4"
             @keydown.escape.window="addonModal.open = false">
            <div class="bg-white rounded-t-2xl sm:rounded-2xl border border-slate-200 sm:max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl max-h-[90dvh] overflow-y-auto safe-bottom-bar" @click.outside="addonModal.open = false">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="h-10 w-10 rounded-xl flex items-center justify-center shrink-0"
                             :class="addonModal.type === 'deduction' ? 'bg-rose-50 text-rose-600' : 'bg-brand-50 text-brand-600'">
                            <template x-if="addonModal.type !== 'deduction'">
                                <x-icon name="plus" class="w-5 h-5" />
                            </template>
                            <template x-if="addonModal.type === 'deduction'">
                                <span class="text-xl font-bold leading-none">&minus;</span>
                            </template>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-slate-900"
                                x-text="addonModal.type === 'deduction' ? @js(__('pos.deduction_queue_modal_title')) : @js(__('pos.addon_queue_modal_title'))"></h3>
                            <p class="text-xs text-slate-500 mt-0.5 font-mono truncate">
                                <span x-text="addonModal.plate"></span> · <span x-text="addonModal.invoice"></span>
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="addonModal.open = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer" aria-label="Close">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <!-- Mode Switcher: Add-on (+) vs Service Deduction (-) -->
                <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-slate-100">
                    <button type="button"
                            @click="addonModal.type = 'addon'"
                            class="px-3 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="addonModal.type !== 'deduction' ? 'bg-white text-brand-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                        + {{ __('pos.add_addon') }}
                    </button>
                    <button type="button"
                            @click="addonModal.type = 'deduction'"
                            class="px-3 py-2 rounded-lg text-xs font-semibold transition cursor-pointer"
                            :class="addonModal.type === 'deduction' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'">
                        &minus; {{ __('pos.add_deduction') }}
                    </button>
                </div>

                <div x-show="addonModal.isPaid" x-cloak class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800"
                     x-text="addonModal.type === 'deduction' ? @js(__('pos.deduction_queue_paid_notice')) : @js(__('pos.addon_queue_paid_notice'))">
                </div>

                <template x-if="addonModal.type !== 'deduction' && addonPresets.length > 0">
                    <div class="space-y-1.5">
                        <p class="text-xs text-slate-500">{{ __('pos.addon_quick_picks') }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="preset in addonPresets" :key="preset.id">
                                <button type="button"
                                        @click="applyQueuePreset(preset)"
                                        class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700 transition cursor-pointer">
                                    <span x-text="preset.name"></span>
                                    <span class="text-slate-400">·</span>
                                    <span class="tabular-nums font-semibold" x-text="formatIdr((addonModal.vehicleTypeId && preset.by_vehicle && preset.by_vehicle[addonModal.vehicleTypeId]) ? preset.by_vehicle[addonModal.vehicleTypeId] : preset.price)"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </template>

                <form :action="addonModal.actionUrl" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="type" :value="addonModal.type">

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5"
                               x-text="(addonModal.type === 'deduction' ? @js(__('pos.deduction_name')) : @js(__('pos.addon_name'))) + ' *'"></label>
                        <input type="text"
                               name="name"
                               x-model="addonModal.name"
                               maxlength="150"
                               required
                               :placeholder="addonModal.type === 'deduction' ? @js(__('pos.deduction_name_placeholder')) : @js(__('pos.addon_name_placeholder'))"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5"
                                   x-text="(addonModal.type === 'deduction' ? @js(__('pos.deduction_price')) : @js(__('pos.addon_price'))) + ' *'"></label>
                            <input type="hidden" name="price" :value="addonModal.price">
                            <input type="text"
                                   inputmode="numeric"
                                   :value="addonModal.priceDisplay"
                                   @input="onQueueAddonPriceInput($event)"
                                   required
                                   :placeholder="addonModal.type === 'deduction' ? @js(__('pos.deduction_price_placeholder')) : @js(__('pos.addon_price_placeholder'))"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.quantity') }}</label>
                            <input type="number"
                                   name="quantity"
                                   x-model.number="addonModal.quantity"
                                   min="1"
                                   max="50"
                                   required
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500">
                        </div>
                    </div>

                    <p x-show="queueDeductionInvalid()" x-cloak class="text-xs font-medium text-rose-600">
                        {{ __('pos.deduction_exceeds_total') }}
                    </p>

                    <div class="rounded-xl bg-slate-900 text-white p-3.5 text-xs space-y-1 tabular-nums">
                        <div class="flex justify-between" :class="addonModal.type === 'deduction' ? 'text-rose-300' : 'text-slate-300'">
                            <span x-text="addonModal.type === 'deduction' ? @js(__('pos.deductions')) : @js(__('pos.addons'))"></span>
                            <span x-text="(addonModal.type === 'deduction' ? '-' : '+') + formatIdr(queueAddonSubtotal())"></span>
                        </div>
                        <div class="flex justify-between text-sm font-bold pt-1 border-t border-slate-700">
                            <span>{{ __('pos.addon_new_total') }}</span>
                            <span x-text="formatIdr(queueNewTotal())"></span>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2 pt-1">
                        <x-button type="button" variant="secondary" size="md" class="w-full sm:w-auto" @click="addonModal.open = false">
                            {{ __('app.cancel') }}
                        </x-button>
                        <x-button type="submit" variant="primary" size="md" class="w-full sm:w-auto" x-bind:disabled="addonModal.name.trim().length === 0 || addonModal.price <= 0 || queueDeductionInvalid()">
                            <span x-text="addonModal.type === 'deduction' ? @js(__('pos.save_deduction')) : @js(__('pos.save_addon'))"></span>
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
