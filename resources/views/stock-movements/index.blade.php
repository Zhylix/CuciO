@extends('layouts.app')

@section('title', __('app.stock_movements'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('inventory.record_movement')">
        <form action="{{ route('stock-movements.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-select name="inventory_item_id" :label="__('inventory.item_name')" required>
                @foreach($items as $item)
                    <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->current_stock }} {{ $item->unit }})</option>
                @endforeach
            </x-select>

            <x-select name="type" :label="__('inventory.movement_type')" required>
                <option value="purchase">{{ __('inventory.movement_types.purchase') }}</option>
                <option value="usage">{{ __('inventory.movement_types.usage') }}</option>
                <option value="adjustment">{{ __('inventory.movement_types.adjustment') }}</option>
            </x-select>

            <x-input name="quantity" type="number" step="0.01" :label="__('inventory.quantity_change')" class="tabular-nums" required />

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('inventory.unit_cost') }} (Rp)</label>
                <x-rupiah-input name="unit_cost" :value="old('unit_cost')" />
            </div>

            <x-input name="notes" :label="__('app.notes')" :value="old('notes')" />

            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('inventory.moved_at') }}</th>
                    <th>{{ __('inventory.item_name') }}</th>
                    <th>{{ __('inventory.movement_type') }}</th>
                    <th class="text-right">{{ __('inventory.quantity_change') }}</th>
                    <th class="text-right">{{ __('inventory.stock_after') }}</th>
                    <th>{{ __('app.notes') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $mov)
                    <tr>
                        <td class="text-xs text-slate-500 tabular-nums whitespace-nowrap">@wib($mov->moved_at, 'Y-m-d H:i')</td>
                        <td class="font-medium text-slate-900">
                            <div class="flex items-center gap-2.5">
                                <x-image-thumb :src="$mov->inventoryItem?->image_url" :alt="$mov->inventoryItem?->name" size="h-8 w-8" />
                                <span>{{ $mov->inventoryItem?->name }}</span>
                            </div>
                        </td>
                        <td>{{ __('inventory.movement_types.' . $mov->type) }}</td>
                        <td class="text-right font-semibold tabular-nums {{ $mov->quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $mov->quantity_change >= 0 ? '+' : '' }}{{ $mov->quantity_change }}
                        </td>
                        <td class="text-right tabular-nums">{{ $mov->stock_after }} {{ $mov->inventoryItem?->unit }}</td>
                        <td class="text-xs text-slate-500">{{ $mov->notes ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty-state icon="arrows-right-left" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($movements->hasPages())
                <x-slot:pagination>{{ $movements->links() }}</x-slot:pagination>
            @endif
        </x-table>
    </div>
</div>
@endsection
