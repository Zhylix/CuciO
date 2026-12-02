@extends('layouts.app')

@section('title', __('app.vehicle_types'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6" x-data="{
    editModal: { open: false, action: '', name: '', code: '', price: 0, description: '' },
    openEdit(payload) {
        this.editModal = { open: true, ...payload };
    }
}">
    <x-card :title="__('app.create')">
        <form action="{{ route('vehicle-types.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="name" :label="__('app.name')" :value="old('name')" required />
            <x-input name="code" :label="__('app.code')" :value="old('code')" class="uppercase font-mono" required />
            <div>
                <label for="price" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.base_wash_price') }} (Rp) <span class="text-rose-500">*</span></label>
                <x-rupiah-input name="price" id="price" :value="old('price', 0)" required />
                @error('price')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
            <x-input name="description" :label="__('app.description')" :value="old('description')" />
            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('app.code') }}</th>
                    <th>{{ __('app.name') }}</th>
                    <th class="text-right">{{ __('pos.base_wash_price') }}</th>
                    <th>{{ __('app.description') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vehicleTypes as $vt)
                    <tr>
                        <td class="font-mono text-xs text-slate-600">{{ $vt->code }}</td>
                        <td class="font-medium text-slate-900">{{ $vt->name }}</td>
                        <td class="text-right font-semibold tabular-nums text-slate-900">{{ \App\Support\Currency::idr($vt->price) }}</td>
                        <td class="text-slate-500">{{ $vt->description ?? '-' }}</td>
                        <td class="text-right space-x-2 whitespace-nowrap">
                            <button type="button"
                                    @click="openEdit({
                                        action: @js(route('vehicle-types.update', $vt)),
                                        name: @js($vt->name),
                                        code: @js($vt->code),
                                        price: @js((int) $vt->price),
                                        description: @js($vt->description ?? '')
                                    })"
                                    class="min-h-[44px] lg:min-h-0 px-2 lg:px-0 inline-flex items-center text-xs font-medium text-brand-700 hover:text-brand-800 hover:underline cursor-pointer">
                                {{ __('app.edit') }}
                            </button>
                            <form action="{{ route('vehicle-types.destroy', $vt) }}" method="POST" class="inline" data-confirm="{{ __('app.confirm_delete') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-[44px] lg:min-h-0 px-2 lg:px-0 inline-flex items-center text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="truck" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    </div>

    <!-- Edit Vehicle Type Modal -->
    <div x-show="editModal.open"
         x-cloak
         x-transition.opacity.duration.150ms
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 backdrop-blur-xs p-0 sm:p-4"
         @keydown.escape.window="editModal.open = false">
        <div class="bg-white rounded-t-2xl sm:rounded-2xl border border-slate-200 sm:max-w-md w-full p-5 sm:p-6 space-y-4 shadow-xl" @click.outside="editModal.open = false">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">{{ __('app.edit') }} {{ __('pos.vehicle_type') }}</h3>
                <button type="button" @click="editModal.open = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer" aria-label="Close">
                    <x-icon name="x-mark" class="w-5 h-5" />
                </button>
            </div>
            <form :action="editModal.action" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <x-input name="name" :label="__('app.name')" x-model="editModal.name" required />
                <x-input name="code" :label="__('app.code')" x-model="editModal.code" class="uppercase font-mono" required />
                <x-input name="price" type="number" min="0" :label="__('pos.base_wash_price') . ' (Rp)'" x-model="editModal.price" class="tabular-nums" required />
                <x-input name="description" :label="__('app.description')" x-model="editModal.description" />
                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" @click="editModal.open = false">{{ __('app.cancel') }}</x-button>
                    <x-button type="submit">{{ __('app.save') }}</x-button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
