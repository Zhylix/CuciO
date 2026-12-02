@extends('layouts.app')

@section('title', __('app.services'))

@section('content')
<div class="space-y-4">
    <div class="flex justify-end">
        <x-button :href="route('services.create')" size="sm">
            <x-icon name="plus" class="w-4 h-4" />
            <span>{{ __('app.create') }}</span>
        </x-button>
    </div>

    <x-table>
        <thead>
            <tr>
                <th>{{ __('app.code') }}</th>
                <th>{{ __('app.name') }}</th>
                <th>{{ __('pos.vehicle_type') }}</th>
                <th>{{ __('inventory.recipe') }}</th>
                <th class="text-right">{{ __('pos.unit_price') }}</th>
                <th>{{ __('app.status') }}</th>
                <th class="text-right">{{ __('app.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($services as $service)
                <tr>
                    <td class="font-mono text-xs text-slate-600">{{ $service->code }}</td>
                    <td class="font-medium text-slate-900">
                        <div class="flex items-center gap-3">
                            <x-image-thumb :src="$service->image_url" :alt="$service->name" />
                            <div class="flex items-center gap-1.5">
                                <span>{{ $service->name }}</span>
                                @if($service->is_addon)
                                    <x-badge variant="neutral" size="sm">{{ __('pos.addons') }}</x-badge>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>{{ $service->vehicleType?->name ?? __('app.all') }}</td>
                    <td class="text-xs text-slate-600">
                        @if($service->recipes->isEmpty())
                            <x-badge variant="warning" size="sm">{{ __('inventory.no_recipe_badge') }}</x-badge>
                        @else
                            {{ $service->recipes->map(fn($r) => ($r->inventoryItem?->name ?? '-') . ' (' . $r->quantity_used . ' ' . ($r->inventoryItem?->unit ?? '') . ')')->implode(', ') }}
                        @endif
                    </td>
                    <td class="text-right font-semibold tabular-nums text-slate-900">
                        @if(!$service->is_addon && (int) $service->price === 0)
                            <span class="text-xs font-normal text-slate-500">{{ __('pos.included_in_vehicle_type') }}</span>
                        @else
                            {{ \App\Support\Currency::idr($service->price) }}
                        @endif
                    </td>
                    <td>
                        <x-badge :variant="$service->is_active ? 'success' : 'neutral'" size="sm" dot>
                            {{ $service->is_active ? __('app.active') : __('app.inactive') }}
                        </x-badge>
                    </td>
                    <td class="text-right space-x-2">
                        <a href="{{ route('services.edit', $service) }}" class="min-h-[44px] lg:min-h-0 inline-flex items-center px-2 lg:px-0 text-xs font-medium text-brand-700 hover:text-brand-800 hover:underline">{{ __('app.edit') }}</a>
                        <form action="{{ route('services.destroy', $service) }}" method="POST" class="inline" data-confirm="{{ __('app.confirm_delete') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="min-h-[44px] lg:min-h-0 inline-flex items-center px-2 lg:px-0 text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-empty-state icon="sparkles" :title="__('app.no_data')" />
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($services->hasPages())
            <x-slot:pagination>{{ $services->links() }}</x-slot:pagination>
        @endif
    </x-table>
</div>
@endsection
