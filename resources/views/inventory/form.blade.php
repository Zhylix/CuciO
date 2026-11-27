@extends('layouts.app')

@section('title', $item->exists ? __('app.edit') . ' ' . $item->name : __('app.create') . ' ' . __('app.inventory'))

@section('content')
<div class="max-w-xl">
    <x-card :title="$item->exists ? __('app.edit') . ' ' . $item->name : __('app.create') . ' ' . __('app.inventory')">
        <form action="{{ $item->exists ? route('inventory-items.update', $item) : route('inventory-items.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if($item->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="sku" :label="__('inventory.sku')" :value="old('sku', $item->sku)" class="uppercase font-mono" required />
                <x-input name="name" :label="__('inventory.item_name')" :value="old('name', $item->name)" required />
                <x-input name="unit" :label="__('inventory.unit')" :value="old('unit', $item->unit)" required />

                @if(! $item->exists)
                    <x-input name="current_stock" type="number" step="0.01" min="0" :label="__('inventory.current_stock')" :value="old('current_stock', 0)" class="tabular-nums" required />
                @endif

                <x-input name="min_stock" type="number" step="0.01" min="0" :label="__('inventory.min_stock')" :value="old('min_stock', $item->min_stock ?? 0)" class="tabular-nums" required />

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('inventory.unit_cost') }} (Rp) <span class="text-rose-500">*</span></label>
                    <x-rupiah-input name="unit_cost" :value="old('unit_cost', $item->unit_cost ?? 0)" required />
                </div>

                <x-select name="supplier_id" :label="__('inventory.supplier')" wrapperClass="sm:col-span-2">
                    <option value="">-</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id', $item->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </x-select>
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>{{ __('app.active') }}</span>
            </label>

            <x-image-upload name="image" :current-url="$item->image_url" />

            <div class="flex items-center gap-3 pt-2">
                <x-button type="submit">{{ __('app.save') }}</x-button>
                <x-button :href="route('inventory-items.index')" variant="secondary">{{ __('app.cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
