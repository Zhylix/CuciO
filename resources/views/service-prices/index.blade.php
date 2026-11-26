@extends('layouts.app')

@section('title', __('nav.service_prices'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-semibold text-slate-800 mb-4">{{ __('app.create') }}</h2>
        <form action="{{ route('service-prices.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('nav.services') }} *</label>
                <select name="service_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($services as $service)
                        <option value="{{ $service->id }}">{{ $service->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('nav.vehicle_types') }} *</label>
                <select name="vehicle_type_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}">{{ $vt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('pos.unit_price') }} (Rp) *</label>
                <x-rupiah-input name="price" :value="old('price')" required />
            </div>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                <span>{{ __('app.active') }}</span>
            </label>
            <button type="submit" class="w-full py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('nav.services') }}</th>
                    <th class="px-4 py-3">{{ __('nav.vehicle_types') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('pos.unit_price') }}</th>
                    <th class="px-4 py-3">{{ __('app.status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($servicePrices as $sp)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $sp->service?->name }}</td>
                        <td class="px-4 py-3">{{ $sp->vehicleType?->name }}</td>
                        <td class="px-4 py-3 text-right">
                            <form action="{{ route('service-prices.update', $sp) }}" method="POST" class="inline-flex items-center gap-1 justify-end">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="is_active" value="{{ $sp->is_active ? 1 : 0 }}">
                                <x-rupiah-input name="price" :value="$sp->price" required wrapper-class="w-32" class="w-full rounded border border-slate-300 px-2 py-1 text-sm text-right" />
                                <button type="submit" class="px-2 py-1 rounded bg-sky-600 text-white text-xs">{{ __('app.save') }}</button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $sp->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $sp->is_active ? __('app.active') : __('app.inactive') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <form action="{{ route('service-prices.destroy', $sp) }}" method="POST" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 hover:underline">{{ __('app.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $servicePrices->links() }}</div>
    </div>
</div>
@endsection
