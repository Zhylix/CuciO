@extends('layouts.app')

@section('title', __('nav.service_prices'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('service-prices.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-select name="service_id" :label="__('nav.services')" required>
                @foreach($services as $service)
                    <option value="{{ $service->id }}">{{ $service->name }}</option>
                @endforeach
            </x-select>

            <x-select name="vehicle_type_id" :label="__('nav.vehicle_types')" required>
                @foreach($vehicleTypes as $vt)
                    <option value="{{ $vt->id }}">{{ $vt->name }}</option>
                @endforeach
            </x-select>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.unit_price') }} (Rp) <span class="text-rose-500">*</span></label>
                <x-rupiah-input name="price" :value="old('price')" required />
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>{{ __('app.active') }}</span>
            </label>

            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('nav.services') }}</th>
                    <th>{{ __('nav.vehicle_types') }}</th>
                    <th class="text-right">{{ __('pos.unit_price') }}</th>
                    <th>{{ __('app.status') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($servicePrices as $sp)
                    <tr>
                        <td class="font-medium text-slate-900">
                            <div class="flex items-center gap-2.5">
                                <x-image-thumb :src="$sp->service?->image_url" :alt="$sp->service?->name" size="h-8 w-8" />
                                <span>{{ $sp->service?->name }}</span>
                            </div>
                        </td>
                        <td>{{ $sp->vehicleType?->name }}</td>
                        <td class="text-right">
                            <form action="{{ route('service-prices.update', $sp) }}" method="POST" class="inline-flex items-center gap-1.5 justify-end">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="is_active" value="{{ $sp->is_active ? 1 : 0 }}">
                                <x-rupiah-input name="price" :value="$sp->price" required wrapper-class="w-32" class="w-full rounded-lg border border-slate-300 px-2 py-1 text-sm text-right tabular-nums" />
                                <x-button type="submit" size="xs">{{ __('app.save') }}</x-button>
                            </form>
                        </td>
                        <td>
                            <x-badge :variant="$sp->is_active ? 'success' : 'neutral'" size="sm" dot>
                                {{ $sp->is_active ? __('app.active') : __('app.inactive') }}
                            </x-badge>
                        </td>
                        <td class="text-right">
                            <form action="{{ route('service-prices.destroy', $sp) }}" method="POST" data-confirm="{{ __('app.confirm_delete') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-[44px] lg:min-h-0 px-2 lg:px-0 inline-flex items-center text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="tag" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($servicePrices->hasPages())
                <x-slot:pagination>{{ $servicePrices->links() }}</x-slot:pagination>
            @endif
        </x-table>
    </div>
</div>
@endsection
