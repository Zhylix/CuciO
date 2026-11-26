@extends('layouts.app')

@section('title', __('app.washers'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-semibold text-slate-800 mb-4">{{ __('app.create') }}</h2>
        <form action="{{ route('washers.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('app.name') }} *</label>
                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('app.phone') }}</label>
                <input type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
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
                <label class="block text-xs text-slate-600 mb-1">{{ __('pos.commission') }}</label>
                <div class="flex gap-2">
                    <select name="commission_type" x-model="type" @change="syncDisplay()" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="percentage">%</option>
                        <option value="fixed">Rp</option>
                    </select>
                    <input type="hidden" name="commission_value" :value="raw">
                    <input type="text" inputmode="numeric" :value="display" @input="onInput($event)"
                           :placeholder="type === 'fixed' ? 'Rp 0' : '15'"
                           required class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('app.name') }}</th>
                    <th class="px-4 py-3">{{ __('app.phone') }}</th>
                    <th class="px-4 py-3">{{ __('pos.commission') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($washers as $washer)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $washer->name }}</td>
                        <td class="px-4 py-3">{{ $washer->phone ?? '-' }}</td>
                        <td class="px-4 py-3">
                            {{ $washer->commission_type === 'fixed' ? \App\Support\Currency::idr($washer->commission_value) : $washer->commission_value . '%' }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form action="{{ route('washers.destroy', $washer) }}" method="POST" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 hover:underline">{{ __('app.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
