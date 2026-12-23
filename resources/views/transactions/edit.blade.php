@extends('layouts.app')

@section('title', __('pos.edit_transaction').' · '.$transaction->invoice_number)

@section('content')
@php
    $displayTz = config('app.display_timezone', 'Asia/Jakarta');
    $initialDate = old(
        'transaction_at',
        $transaction->transaction_at?->copy()->timezone($displayTz)->toDateString() ?? now($displayTz)->toDateString()
    );
    $initialPlate = old('plate_number', $transaction->plate_number === '-' ? '' : $transaction->plate_number);
    $initialVehicleTypeId = (string) old('vehicle_type_id', $transaction->vehicle_type_id ?? '');
    $initialCustomerId = (string) old('customer_id', $transaction->customer_id ?? '');
    $initialWasherId = (string) old('washer_id', $transaction->washer_id ?? '');
    $initialWashStatus = (string) old('wash_status', $transaction->wash_status);
    $initialPaymentStatus = (string) old('payment_status', $transaction->payment_status);
    $initialPaymentMethod = (string) old('payment_method', $transaction->payment_method);
    $initialDiscount = (int) \App\Support\Currency::parseIdr(old('discount_amount', $transaction->discount_amount));
    $initialDiscountReason = (string) old('discount_reason', $transaction->discount_reason ?? '');
    $initialNotes = (string) old('notes', $transaction->notes ?? '');

    $oldItems = old('items');
    $selectedServicesInit = [];
    if (is_array($oldItems)) {
        foreach ($oldItems as $row) {
            if (! empty($row['service_id'])) {
                $selectedServicesInit[(int) $row['service_id']] = max(1, (int) ($row['quantity'] ?? 1));
            }
        }
    } else {
        $selectedServicesInit = $initialServiceItems;
    }

    $oldCustomAddons = old('custom_addons');
    $addonsInit = is_array($oldCustomAddons) ? $oldCustomAddons : $initialCustomAddons;
    $mainServices = $services->where('is_addon', false)->values();
@endphp

<div class="max-w-4xl space-y-6"
     x-data="transactionEditForm({
         vehiclePriceMap: @js($vehiclePriceMap),
         priceMap: @js($priceMap),
         addonPresets: @js($addonPresets),
         customers: @js($customersJson),
         initialVehicleTypeId: @js($initialVehicleTypeId),
         initialCustomerId: @js($initialCustomerId),
         initialPlate: @js($initialPlate),
         initialDiscount: @js($initialDiscount),
         initialSelectedServices: @js($selectedServicesInit),
         initialAddons: @js($addonsInit)
     })">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-900 tracking-tight">
                {{ __('pos.edit_transaction') }}
                <span class="font-mono text-brand-700">{{ $transaction->invoice_number }}</span>
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('pos.edit_transaction_hint') }}</p>
        </div>
        <div class="flex items-center gap-2">
            <x-button :href="route('transactions.show', $transaction)" variant="secondary" size="sm">
                {{ __('app.back') }}
            </x-button>
        </div>
    </div>

    <x-card>
        <form action="{{ route('transactions.update', $transaction) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input
                    name="transaction_at"
                    type="date"
                    :label="__('pos.transaction_at')"
                    :value="$initialDate"
                    :hint="__('pos.transaction_at_hint')"
                    required
                    class="py-2.5 tabular-nums"
                />

                <x-input
                    name="plate_number"
                    :label="__('pos.plate_number')"
                    x-model="plateNumber"
                    placeholder="B 1234 XYZ"
                    class="py-2.5 font-mono uppercase"
                />

                <x-select name="vehicle_type_id" :label="__('pos.vehicle_type')" x-model="vehicleTypeId" class="py-2.5">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}" @selected($initialVehicleTypeId === (string) $vt->id)>
                            {{ $vt->name }}@if((int) $vt->price > 0) — {{ \App\Support\Currency::idr($vt->price) }}@endif
                        </option>
                    @endforeach
                </x-select>

                <x-select name="washer_id" :label="__('pos.washer')" class="py-2.5">
                    <option value="">-</option>
                    @foreach($washers as $washer)
                        <option value="{{ $washer->id }}" @selected($initialWasherId === (string) $washer->id)>
                            {{ $washer->name }}
                        </option>
                    @endforeach
                </x-select>

                <x-select name="customer_id" :label="__('pos.customer')" x-model="customerId" @change="onCustomerChange()" class="py-2.5">
                    <option value="">{{ __('pos.walk_in') }}</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}" @selected($initialCustomerId === (string) $customer->id)>
                            {{ $customer->name }} ({{ $customer->plate_number ?? $customer->phone }})
                        </option>
                    @endforeach
                </x-select>

                <x-input
                    name="customer_name"
                    :label="__('app.name').' ('.__('pos.walk_in').')'"
                    :value="old('customer_name', $transaction->customer_name)"
                    :placeholder="__('pos.walk_in')"
                    class="py-2.5"
                />
            </div>

            @if($mainServices->isNotEmpty())
                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <h3 class="text-sm font-semibold text-slate-900">{{ __('pos.main_services') }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($mainServices as $service)
                            @php
                                $sid = $service->id;
                            @endphp
                            <div class="flex items-center justify-between gap-2 rounded-xl border p-3 transition"
                                 :class="isServiceSelected({{ $sid }}) ? 'border-brand-300 bg-brand-50/60' : 'border-slate-200 bg-slate-50/40'">
                                <label class="flex items-center gap-2.5 min-w-0 cursor-pointer flex-1">
                                    <input type="checkbox"
                                           :checked="isServiceSelected({{ $sid }})"
                                           @change="toggleService({{ $sid }})"
                                           class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                    <div class="min-w-0">
                                        <div class="text-sm font-medium text-slate-900 truncate">{{ $service->name }}</div>
                                        <div class="text-xs text-slate-500 tabular-nums" x-text="formatIdr(getServicePrice({{ $sid }}))"></div>
                                    </div>
                                </label>
                                <div x-show="isServiceSelected({{ $sid }})" x-cloak class="flex items-center gap-1.5 shrink-0">
                                    <input type="number"
                                           min="1"
                                           max="50"
                                           :value="selectedServices[{{ $sid }}] || 1"
                                           @input="setServiceQty({{ $sid }}, $event.target.value)"
                                           class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-xs tabular-nums text-slate-900">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <template x-for="(entry, idx) in selectedServiceEntries()" :key="entry.service_id">
                        <div>
                            <input type="hidden" :name="'items[' + idx + '][service_id]'" :value="entry.service_id">
                            <input type="hidden" :name="'items[' + idx + '][quantity]'" :value="entry.quantity">
                        </div>
                    </template>
                </div>
            @endif

            @error('items')
                <p class="text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror

            <!-- Custom Add-ons & Service Deductions -->
            <div class="pt-4 border-t border-slate-200 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-semibold text-slate-900">{{ __('pos.addons_and_deductions') }}</h3>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                @click="addAddon('', 0, 'addon')"
                                class="min-h-[40px] sm:min-h-0 inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 sm:py-1.5 rounded-lg border border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 transition cursor-pointer">
                            <x-icon name="plus" class="w-4 h-4" />
                            <span>{{ __('pos.add_addon') }}</span>
                        </button>
                        <button type="button"
                                @click="addAddon('', 0, 'deduction')"
                                class="min-h-[40px] sm:min-h-0 inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-2 sm:py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 transition cursor-pointer">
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
                            <div class="sm:col-span-1 flex items-center justify-end">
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

                @if($errors->has('custom_addons') || $errors->has('custom_addons.*'))
                    <p class="text-xs text-rose-600">{{ $errors->first('custom_addons') ?: $errors->first('custom_addons.*') }}</p>
                @endif
            </div>

            <!-- Status, Payment & Discount -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-200">
                <x-select name="wash_status" :label="__('pos.wash_status')" class="py-2.5" required>
                    @foreach(['waiting', 'washing', 'ready', 'completed'] as $status)
                        <option value="{{ $status }}" @selected($initialWashStatus === $status)>
                            {{ __('pos.wash_statuses.'.$status) }}
                        </option>
                    @endforeach
                </x-select>

                <x-select name="payment_status" :label="__('pos.payment_status')" class="py-2.5" required>
                    <option value="unpaid" @selected($initialPaymentStatus === 'unpaid')>{{ __('pos.payment_statuses.unpaid') }}</option>
                    <option value="paid" @selected($initialPaymentStatus === 'paid')>{{ __('pos.payment_statuses.paid') }}</option>
                </x-select>

                <x-select name="payment_method" :label="__('pos.payment_method')" class="py-2.5" required>
                    @foreach(['cash', 'qris', 'transfer', 'debit'] as $method)
                        <option value="{{ $method }}" @selected($initialPaymentMethod === $method)>
                            {{ __('pos.payment_methods.'.$method) }}
                        </option>
                    @endforeach
                </x-select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <input type="hidden" name="discount_amount" :value="discount">
                    <x-input
                        type="text"
                        inputmode="numeric"
                        :label="__('pos.discount').' (Rp)'"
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

                <div x-show="discount > 0" x-cloak>
                    <x-input
                        name="discount_reason"
                        :label="__('pos.discount').' — Alasan (min. 5 karakter)'"
                        :value="$initialDiscountReason"
                        x-bind:required="discount > 0"
                        placeholder="Contoh: Diskon pelanggan tetap / promo"
                        class="py-2.5"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4">
                <x-input
                    name="notes"
                    :label="__('app.notes')"
                    :value="$initialNotes"
                    placeholder="Catatan tambahan (opsional)"
                    class="py-2.5"
                />

                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4">
                    <x-input
                        name="edit_reason"
                        :label="__('pos.edit_reason').' (min. 5 karakter) *'"
                        :value="old('edit_reason')"
                        :placeholder="__('pos.edit_reason_placeholder')"
                        required
                        class="py-2.5 bg-white"
                    />
                </div>
            </div>

            <!-- Live Summary -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 space-y-1.5 text-sm text-right tabular-nums">
                <div class="text-slate-600">
                    {{ __('pos.subtotal') }}:
                    <span class="font-semibold text-slate-900" x-text="formatIdr(subtotal())"></span>
                </div>
                <div class="text-slate-600">
                    {{ __('pos.discount') }}:
                    <span class="font-semibold text-rose-600" x-text="formatIdr(effectiveDiscount())"></span>
                </div>
                <div class="text-lg font-bold text-slate-900">
                    {{ __('pos.total') }}:
                    <span x-text="formatIdr(total())"></span>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                <x-button :href="route('transactions.show', $transaction)" variant="secondary">
                    {{ __('app.cancel') }}
                </x-button>
                <x-button type="submit" variant="primary">
                    {{ __('pos.save_changes') }}
                </x-button>
            </div>
        </form>
    </x-card>
</div>

<script>
function transactionEditForm(config) {
    let nextAddonId = 1;
    const formatIdr = (num) => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.max(0, Math.round(Number(num) || 0)));
    const parseDigits = (str) => {
        const cleaned = String(str || '').replace(/\D+/g, '');
        return cleaned === '' ? 0 : parseInt(cleaned, 10);
    };

    return {
        vehiclePriceMap: config.vehiclePriceMap || {},
        priceMap: config.priceMap || {},
        addonPresets: config.addonPresets || [],
        customers: config.customers || [],
        vehicleTypeId: String(config.initialVehicleTypeId || ''),
        customerId: String(config.initialCustomerId || ''),
        plateNumber: config.initialPlate || '',
        selectedServices: Object.assign({}, config.initialSelectedServices || {}),
        addons: (config.initialAddons || []).map((a) => {
            const price = parseDigits(a.price);
            return {
                id: nextAddonId++,
                type: a.type === 'deduction' ? 'deduction' : 'addon',
                name: a.name || '',
                price: price,
                priceDisplay: price > 0 ? formatIdr(price) : '',
                quantity: Math.max(1, parseInt(a.quantity || 1, 10)),
            };
        }),
        discount: Number(config.initialDiscount || 0),
        discountDisplay: Number(config.initialDiscount || 0) > 0 ? formatIdr(config.initialDiscount) : '',

        formatIdr,

        onCustomerChange() {
            const c = this.customers.find((x) => String(x.id) === String(this.customerId));
            if (!c) return;
            if (c.plate_number) this.plateNumber = c.plate_number;
            if (c.vehicle_type_id) this.vehicleTypeId = String(c.vehicle_type_id);
        },

        isServiceSelected(serviceId) {
            return Object.prototype.hasOwnProperty.call(this.selectedServices, serviceId);
        },

        toggleService(serviceId) {
            if (this.isServiceSelected(serviceId)) {
                delete this.selectedServices[serviceId];
            } else {
                this.selectedServices[serviceId] = 1;
            }
            this.selectedServices = Object.assign({}, this.selectedServices);
        },

        setServiceQty(serviceId, val) {
            this.selectedServices[serviceId] = Math.max(1, Math.min(50, parseInt(val || 1, 10)));
        },

        selectedServiceEntries() {
            return Object.entries(this.selectedServices).map(([serviceId, quantity]) => ({
                service_id: Number(serviceId),
                quantity: Math.max(1, Number(quantity) || 1),
            }));
        },

        getServicePrice(serviceId) {
            const info = this.priceMap[serviceId];
            if (!info) return 0;
            if (this.vehicleTypeId && info.by_vehicle && info.by_vehicle[this.vehicleTypeId] !== undefined) {
                return Number(info.by_vehicle[this.vehicleTypeId]) || 0;
            }
            return Number(info.default) || 0;
        },

        addAddon(name = '', price = 0, type = 'addon') {
            const cleanPrice = Math.max(0, parseInt(price || 0, 10));
            this.addons.push({
                id: nextAddonId++,
                type: type === 'deduction' ? 'deduction' : 'addon',
                name: name,
                price: cleanPrice,
                priceDisplay: cleanPrice > 0 ? formatIdr(cleanPrice) : '',
                quantity: 1,
            });
        },

        addPresetAddon(preset) {
            const price = (this.vehicleTypeId && preset.by_vehicle && preset.by_vehicle[this.vehicleTypeId] !== undefined)
                ? preset.by_vehicle[this.vehicleTypeId]
                : preset.price;
            this.addAddon(preset.name, price, 'addon');
        },

        removeAddon(index) {
            this.addons.splice(index, 1);
        },

        onAddonPriceInput(index, event) {
            const parsed = parseDigits(event.target.value);
            this.addons[index].price = parsed;
            this.addons[index].priceDisplay = parsed > 0 ? formatIdr(parsed) : '';
            event.target.value = this.addons[index].priceDisplay;
        },

        onDiscountInput(event) {
            const parsed = parseDigits(event.target.value);
            this.discount = parsed;
            this.discountDisplay = parsed > 0 ? formatIdr(parsed) : '';
            event.target.value = this.discountDisplay;
        },

        subtotal() {
            let sum = 0;
            if (this.vehicleTypeId && this.vehiclePriceMap[this.vehicleTypeId]) {
                sum += Number(this.vehiclePriceMap[this.vehicleTypeId]) || 0;
            }
            for (const entry of this.selectedServiceEntries()) {
                sum += this.getServicePrice(entry.service_id) * entry.quantity;
            }
            for (const addon of this.addons) {
                const line = (Number(addon.price) || 0) * Math.max(1, parseInt(addon.quantity || 1, 10));
                sum += addon.type === 'deduction' ? -line : line;
            }
            return Math.max(0, sum);
        },

        effectiveDiscount() {
            return Math.min(this.subtotal(), Math.max(0, Number(this.discount) || 0));
        },

        total() {
            return Math.max(0, this.subtotal() - this.effectiveDiscount());
        },
    };
}
</script>
@endsection
