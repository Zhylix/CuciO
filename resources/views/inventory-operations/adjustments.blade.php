@extends('layouts.app')

@section('title', __('inventory.adjustments'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('inventory-adjustments.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="adjustment_date" type="date" :label="__('app.date')" :value="old('adjustment_date', now()->toDateString())" required />

            <x-select name="inventory_item_id" :label="__('inventory.item_name')" required>
                @foreach($items as $item)
                    <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->current_stock }} {{ $item->unit }})</option>
                @endforeach
            </x-select>

            <x-input name="quantity_change" type="number" step="0.01" :label="__('inventory.quantity_change') . ' (+/-)'" class="tabular-nums" required />
            <x-input name="reason" :label="__('inventory.reason')" :value="old('reason')" required />

            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('app.date') }}</th>
                    <th>{{ __('inventory.item_name') }}</th>
                    <th class="text-right">{{ __('inventory.quantity_change') }}</th>
                    <th>{{ __('inventory.reason') }}</th>
                    <th>{{ __('app.users') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($adjustments as $adj)
                    <tr>
                        <td class="text-slate-500 tabular-nums whitespace-nowrap">{{ $adj->adjustment_date?->format('Y-m-d') }}</td>
                        <td class="font-medium text-slate-900">
                            <div class="flex items-center gap-2.5">
                                <x-image-thumb :src="$adj->inventoryItem?->image_url" :alt="$adj->inventoryItem?->name" size="h-8 w-8" />
                                <span>{{ $adj->inventoryItem?->name }}</span>
                            </div>
                        </td>
                        <td class="text-right font-semibold tabular-nums whitespace-nowrap {{ $adj->quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $adj->quantity_change >= 0 ? '+' : '' }}{{ $adj->quantity_change }} {{ $adj->inventoryItem?->unit }}
                        </td>
                        <td class="text-xs text-slate-600">{{ $adj->reason }}</td>
                        <td class="text-xs text-slate-500">{{ $adj->user?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="adjustments" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($adjustments->hasPages())
                <x-slot:pagination>{{ $adjustments->links() }}</x-slot:pagination>
            @endif
        </x-table>
    </div>
</div>
@endsection
