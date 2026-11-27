@extends('layouts.app')

@section('title', __('app.inventory'))

@section('content')
<div class="space-y-4">
    <div class="flex justify-end">
        <x-button :href="route('inventory-items.create')" size="sm">
            <x-icon name="plus" class="w-4 h-4" />
            <span>{{ __('app.create') }}</span>
        </x-button>
    </div>

    <x-table>
        <thead>
            <tr>
                <th>{{ __('inventory.sku') }}</th>
                <th>{{ __('inventory.item_name') }}</th>
                <th>{{ __('inventory.supplier') }}</th>
                <th class="text-right">{{ __('inventory.current_stock') }}</th>
                <th class="text-right">{{ __('inventory.min_stock') }}</th>
                <th class="text-right">{{ __('inventory.unit_cost') }}</th>
                <th>{{ __('app.status') }}</th>
                <th class="text-right">{{ __('app.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="font-mono text-xs text-slate-600">{{ $item->sku }}</td>
                    <td class="font-medium text-slate-900">
                        <div class="flex items-center gap-3">
                            <x-image-thumb :src="$item->image_url" :alt="$item->name" />
                            <span>{{ $item->name }}</span>
                        </div>
                    </td>
                    <td class="text-slate-500">{{ $item->supplier?->name ?? '-' }}</td>
                    <td class="text-right font-semibold tabular-nums text-slate-900">{{ $item->current_stock }} {{ $item->unit }}</td>
                    <td class="text-right text-slate-500 tabular-nums">{{ $item->min_stock }} {{ $item->unit }}</td>
                    <td class="text-right tabular-nums">{{ \App\Support\Currency::idr($item->unit_cost) }}</td>
                    <td>
                        <x-badge :variant="$item->isLowStock() ? 'danger' : 'success'" size="sm" dot>
                            {{ $item->isLowStock() ? __('inventory.low_stock') : __('inventory.in_stock') }}
                        </x-badge>
                    </td>
                    <td class="text-right space-x-2 whitespace-nowrap">
                        <a href="{{ route('inventory-items.history', $item) }}" class="text-xs font-medium text-slate-600 hover:text-slate-900 hover:underline">{{ __('inventory.item_history') }}</a>
                        <a href="{{ route('inventory-items.edit', $item) }}" class="text-xs font-medium text-brand-600 hover:text-brand-700 hover:underline">{{ __('app.edit') }}</a>
                        @can('delete', $item)
                            <form action="{{ route('inventory-items.destroy', $item) }}" method="POST" class="inline" data-confirm="{{ __('app.confirm_delete') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8">
                        <x-empty-state icon="cube" :title="__('app.no_data')" />
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($items->hasPages())
            <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
        @endif
    </x-table>
</div>
@endsection
