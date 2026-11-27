@extends('layouts.app')

@section('title', __('inventory.usages'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('inventory-usages.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="usage_date" type="date" :label="__('app.date')" :value="old('usage_date', now()->toDateString())" required />

            <x-select name="inventory_item_id" :label="__('inventory.item_name')" required>
                @foreach($items as $item)
                    <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->current_stock }} {{ $item->unit }})</option>
                @endforeach
            </x-select>

            <x-input name="quantity" type="number" step="0.01" min="0.01" :label="__('pos.quantity')" class="tabular-nums" required />
            <x-input name="notes" :label="__('app.notes')" :value="old('notes')" />

            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('app.date') }}</th>
                    <th>{{ __('inventory.item_name') }}</th>
                    <th class="text-right">{{ __('pos.quantity') }}</th>
                    <th>{{ __('app.notes') }}</th>
                    <th>{{ __('app.users') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usages as $usage)
                    <tr>
                        <td class="text-slate-500 tabular-nums whitespace-nowrap">{{ $usage->usage_date?->format('Y-m-d') }}</td>
                        <td class="font-medium text-slate-900">
                            <div class="flex items-center gap-2.5">
                                <x-image-thumb :src="$usage->inventoryItem?->image_url" :alt="$usage->inventoryItem?->name" size="h-8 w-8" />
                                <span>{{ $usage->inventoryItem?->name }}</span>
                            </div>
                        </td>
                        <td class="text-right text-rose-600 font-semibold tabular-nums whitespace-nowrap">-{{ $usage->quantity }} {{ $usage->inventoryItem?->unit }}</td>
                        <td class="text-xs text-slate-600">{{ $usage->notes ?? '-' }}</td>
                        <td class="text-xs text-slate-500">{{ $usage->user?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="arrow-up-tray" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($usages->hasPages())
                <x-slot:pagination>{{ $usages->links() }}</x-slot:pagination>
            @endif
        </x-table>
    </div>
</div>
@endsection
