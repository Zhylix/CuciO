@extends('layouts.app')

@section('title', __('app.washers'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('washers.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="name" :label="__('app.name')" :value="old('name')" required />
            <x-input name="phone" type="tel" inputmode="tel" :label="__('app.phone')" :value="old('phone')" />
            <div x-data="{
                    type: '{{ old('commission_type', 'percentage') }}',
                    raw: '{{ old('commission_value', 15) }}',
                    display: '',
                    syncDisplay() {
                        this.display = this.type === 'fixed' && this.raw !== '' ? window.formatRupiah(this.raw) : this.raw;
                    },
                    onInput(e) {
                        const digits = e.target.value.replace(/\D/g, '');
                        this.raw = digits;
                        this.display = this.type === 'fixed' && digits ? window.formatRupiah(digits) : digits;
                    }
                 }"
                 x-init="syncDisplay()">
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.commission') }}</label>
                <div class="flex gap-2">
                    <select name="commission_type" x-model="type" @change="syncDisplay()" aria-label="{{ __('pos.commission') }}"
                            class="min-h-[44px] lg:min-h-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-base sm:text-sm text-slate-900 focus:outline-none focus:ring-2 focus:border-brand-500 focus:ring-brand-500/20">
                        <option value="percentage">%</option>
                        <option value="fixed">Rp</option>
                    </select>
                    <input type="hidden" name="commission_value" :value="raw">
                    <input type="text" inputmode="numeric" :value="display" @input="onInput($event)" aria-label="{{ __('pos.commission') }}"
                           :placeholder="type === 'fixed' ? 'Rp 0' : '15'"
                           required
                           class="flex-1 min-h-[44px] lg:min-h-0 rounded-lg border border-slate-300 bg-white px-3 py-2 text-base sm:text-sm text-slate-900 tabular-nums focus:outline-none focus:ring-2 focus:border-brand-500 focus:ring-brand-500/20">
                </div>
            </div>
            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('app.name') }}</th>
                    <th>{{ __('app.phone') }}</th>
                    <th>{{ __('pos.commission') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($washers as $washer)
                    <tr>
                        <td class="font-medium text-slate-900">{{ $washer->name }}</td>
                        <td class="tabular-nums">{{ $washer->phone ?? '-' }}</td>
                        <td class="tabular-nums font-medium">
                            <x-badge variant="brand" size="sm">
                                {{ $washer->commission_type === 'fixed' ? \App\Support\Currency::idr($washer->commission_value) : $washer->commission_value . '%' }}
                            </x-badge>
                        </td>
                        <td class="text-right">
                            <form action="{{ route('washers.destroy', $washer) }}" method="POST" data-confirm="{{ __('app.confirm_delete') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-[44px] lg:min-h-0 px-2 lg:px-0 inline-flex items-center text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state icon="user-group" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    </div>
</div>
@endsection
