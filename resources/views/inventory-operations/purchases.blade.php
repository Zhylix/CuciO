@extends('layouts.app')

@section('title', __('inventory.purchases'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('inventory-purchases.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="purchase_date" type="date" :label="__('app.date')" :value="old('purchase_date', now()->toDateString())" required />

            <x-select name="inventory_item_id" :label="__('inventory.item_name')" required>
                @foreach($items as $item)
                    <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->current_stock }} {{ $item->unit }})</option>
                @endforeach
            </x-select>

            <x-input name="quantity" type="number" step="0.01" min="0.01" :label="__('pos.quantity')" class="tabular-nums" required />

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('inventory.unit_cost') }} (Rp) <span class="text-rose-500">*</span></label>
                <x-rupiah-input name="unit_cost" :value="old('unit_cost')" required />
            </div>

            <x-select name="supplier_id" :label="__('inventory.supplier')">
                <option value="">-</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                @endforeach
            </x-select>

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
                    <th>{{ __('inventory.supplier') }}</th>
                    <th class="text-right">{{ __('pos.quantity') }}</th>
                    <th class="text-right">{{ __('pos.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $purchase)
                    <tr>
                        <td class="text-slate-500 tabular-nums whitespace-nowrap">{{ $purchase->purchase_date?->format('Y-m-d') }}</td>
                        <td class="font-medium text-slate-900">
                            <div class="flex items-center gap-2.5">
                                <x-image-thumb :src="$purchase->inventoryItem?->image_url" :alt="$purchase->inventoryItem?->name" size="h-8 w-8" />
                                <span>{{ $purchase->inventoryItem?->name }}</span>
                            </div>
                        </td>
                        <td class="text-slate-500">{{ $purchase->supplier?->name ?? '-' }}</td>
                        <td class="text-right text-emerald-600 font-semibold tabular-nums whitespace-nowrap">+{{ $purchase->quantity }} {{ $purchase->inventoryItem?->unit }}</td>
                        <td class="text-right font-semibold tabular-nums text-slate-900 whitespace-nowrap">{{ \App\Support\Currency::idr($purchase->total_cost) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="arrow-down-tray" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($purchases->hasPages())
                <x-slot:pagination>{{ $purchases->links() }}</x-slot:pagination>
            @endif
        </x-table>
    </div>
</div>
@endsection
