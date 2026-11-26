@extends('layouts.app')

@section('title', __('app.services'))

@section('content')
<div class="space-y-4">
    <div class="flex justify-end">
        <a href="{{ route('services.create') }}" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium">
            + {{ __('app.create') }}
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('app.code') }}</th>
                    <th class="px-4 py-3">{{ __('app.name') }}</th>
                    <th class="px-4 py-3">{{ __('pos.vehicle_type') }}</th>
                    <th class="px-4 py-3">{{ __('inventory.recipe') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('pos.unit_price') }}</th>
                    <th class="px-4 py-3">{{ __('app.status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($services as $service)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $service->code }}</td>
                        <td class="px-4 py-3 font-medium">
                            {{ $service->name }}
                            @if($service->is_addon)
                                <span class="ml-1 px-1.5 py-0.5 text-xs rounded bg-slate-100 text-slate-600">{{ __('pos.addons') }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">{{ $service->vehicleType?->name ?? __('app.all') }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            {{ $service->recipes->map(fn($r) => ($r->inventoryItem?->name ?? '-') . ' (' . $r->quantity_used . ' ' . ($r->inventoryItem?->unit ?? '') . ')')->implode(', ') ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-right font-semibold">{{ \App\Support\Currency::idr($service->price) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $service->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $service->is_active ? __('app.active') : __('app.inactive') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('services.edit', $service) }}" class="text-xs text-sky-600 hover:underline">{{ __('app.edit') }}</a>
                            <form action="{{ route('services.destroy', $service) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 hover:underline">{{ __('app.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $services->links() }}</div>
    </div>
</div>
@endsection
