@extends('layouts.app')

@section('title', $item->exists ? __('app.edit') . ' ' . $item->name : __('app.create') . ' ' . __('app.inventory'))

@section('content')
<div class="max-w-xl bg-white rounded-xl border border-slate-200 p-6">
    <form action="{{ $item->exists ? route('inventory-items.update', $item) : route('inventory-items.store') }}" method="POST" class="space-y-4">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('inventory.sku') }} *</label>
                <input type="text" name="sku" value="{{ old('sku', $item->sku) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('inventory.item_name') }} *</label>
                <input type="text" name="name" value="{{ old('name', $item->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('inventory.unit') }} *</label>
                <input type="text" name="unit" value="{{ old('unit', $item->unit) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            @if(! $item->exists)
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('inventory.current_stock') }} *</label>
                    <input type="number" step="0.01" min="0" name="current_stock" value="{{ old('current_stock', 0) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            @endif
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('inventory.min_stock') }} *</label>
                <input type="number" step="0.01" min="0" name="min_stock" value="{{ old('min_stock', $item->min_stock ?? 0) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('inventory.unit_cost') }} (Rp) *</label>
                <x-rupiah-input name="unit_cost" :value="old('unit_cost', $item->unit_cost ?? 0)" required />
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('inventory.supplier') }}</label>
                <select name="supplier_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-</option>
                    @foreach($suppliers as $supplier)
                        <option value="{{ $supplier->id }}" @selected(old('supplier_id', $item->supplier_id) == $supplier->id)>{{ $supplier->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active)) class="rounded border-slate-300">
            <span>{{ __('app.active') }}</span>
        </label>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
            <a href="{{ route('inventory-items.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">{{ __('app.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
