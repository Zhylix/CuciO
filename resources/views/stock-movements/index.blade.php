@extends('layouts.app')

@section('title', __('app.stock_movements'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-semibold text-slate-800 mb-4">{{ __('inventory.record_movement') }}</h2>
        <form action="{{ route('stock-movements.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('inventory.item_name') }} *</label>
                <select name="inventory_item_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($items as $item)
                        <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->current_stock }} {{ $item->unit }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('inventory.movement_type') }} *</label>
                <select name="type" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="purchase">{{ __('inventory.movement_types.purchase') }}</option>
                    <option value="usage">{{ __('inventory.movement_types.usage') }}</option>
                    <option value="adjustment">{{ __('inventory.movement_types.adjustment') }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('inventory.quantity_change') }} *</label>
                <input type="number" step="0.01" name="quantity" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('inventory.unit_cost') }} (Rp)</label>
                <x-rupiah-input name="unit_cost" :value="old('unit_cost')" />
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('app.notes') }}</label>
                <input type="text" name="notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('inventory.moved_at') }}</th>
                    <th class="px-4 py-3">{{ __('inventory.item_name') }}</th>
                    <th class="px-4 py-3">{{ __('inventory.movement_type') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('inventory.quantity_change') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('inventory.stock_after') }}</th>
                    <th class="px-4 py-3">{{ __('app.notes') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($movements as $mov)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $mov->moved_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $mov->inventoryItem?->name }}</td>
                        <td class="px-4 py-3">{{ __('inventory.movement_types.' . $mov->type) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $mov->quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $mov->quantity_change >= 0 ? '+' : '' }}{{ $mov->quantity_change }}
                        </td>
                        <td class="px-4 py-3 text-right">{{ $mov->stock_after }} {{ $mov->inventoryItem?->unit }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $mov->notes ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $movements->links() }}</div>
    </div>
</div>
@endsection
