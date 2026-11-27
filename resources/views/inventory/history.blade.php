@extends('layouts.app')

@section('title', $inventoryItem->name . ' — ' . __('inventory.item_history'))

@section('content')
<div class="space-y-4">
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <x-image-thumb :src="$inventoryItem->image_url" :alt="$inventoryItem->name" size="h-14 w-14" />
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ $inventoryItem->name }} ({{ $inventoryItem->sku }})</h2>
                <p class="text-xs text-slate-500">
                    {{ __('inventory.current_stock') }}: <strong>{{ $inventoryItem->current_stock }} {{ $inventoryItem->unit }}</strong>
                    · {{ __('inventory.min_stock') }}: {{ $inventoryItem->min_stock }} {{ $inventoryItem->unit }}
                </p>
            </div>
        </div>
        <a href="{{ route('inventory-items.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium">{{ __('app.back') }}</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('inventory.moved_at') }}</th>
                    <th class="px-4 py-3">{{ __('inventory.movement_type') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('inventory.quantity_change') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('inventory.stock_before') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('inventory.stock_after') }}</th>
                    <th class="px-4 py-3">{{ __('app.notes') }}</th>
                    <th class="px-4 py-3">{{ __('app.users') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($movements as $mov)
                    <tr>
                        <td class="px-4 py-3 text-xs text-slate-500">@wib($mov->moved_at, 'Y-m-d H:i')</td>
                        <td class="px-4 py-3">{{ __('inventory.movement_types.' . $mov->type) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $mov->quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $mov->quantity_change >= 0 ? '+' : '' }}{{ $mov->quantity_change }}
                        </td>
                        <td class="px-4 py-3 text-right text-slate-500">{{ $mov->stock_before }}</td>
                        <td class="px-4 py-3 text-right font-medium">{{ $mov->stock_after }} {{ $inventoryItem->unit }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $mov->notes ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $mov->user?->name ?? 'System' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $movements->links() }}</div>
    </div>
</div>
@endsection
