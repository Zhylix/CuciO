@extends('layouts.app')

@section('title', $service->exists ? __('app.edit') . ' ' . $service->name : __('app.create') . ' ' . __('app.services'))

@section('content')
@php
    $initialRecipes = old('recipes', $service->recipes->map(fn($r) => [
        'inventory_item_id' => $r->inventory_item_id,
        'quantity_used' => $r->quantity_used,
    ])->values()->all());
@endphp
<div class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6"
     x-data="{ recipes: @js($initialRecipes) }">
    <form action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}" method="POST" class="space-y-4">
        @csrf
        @if($service->exists)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.name') }} *</label>
                <input type="text" name="name" value="{{ old('name', $service->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.code') }} *</label>
                <input type="text" name="code" value="{{ old('code', $service->code) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.vehicle_type') }}</label>
                <select name="vehicle_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">{{ __('app.all') }}</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}" @selected(old('vehicle_type_id', $service->vehicle_type_id) == $vt->id)>{{ $vt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('pos.unit_price') }} (Rp) *</label>
                <x-rupiah-input name="price" :value="old('price', $service->price)" required />
                @if($service->exists && ! auth()->user()->isOwner())
                    <p class="text-xs text-amber-600 mt-1">{{ __('app.price_request_submitted') }}</p>
                @endif
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Minutes *</label>
                <input type="number" name="estimated_minutes" value="{{ old('estimated_minutes', $service->estimated_minutes) }}" min="5" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            @if($service->exists && ! auth()->user()->isOwner())
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.reason') }}</label>
                    <input type="text" name="price_change_reason" value="{{ old('price_change_reason') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
            @endif
        </div>

        <div class="flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_addon" value="1" @checked(old('is_addon', $service->is_addon)) class="rounded border-slate-300">
                <span>{{ __('pos.addons') }}</span>
            </label>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active)) class="rounded border-slate-300">
                <span>{{ __('app.active') }}</span>
            </label>
        </div>

        <!-- Recipes -->
        <div class="border-t border-slate-200 pt-4">
            <div class="flex items-center justify-between mb-2">
                <label class="text-xs font-semibold uppercase text-slate-600">{{ __('inventory.recipe') }}</label>
                <button type="button" @click="recipes.push({ inventory_item_id: '', quantity_used: 1 })"
                        class="text-xs text-sky-600 hover:underline">+ {{ __('app.add') }}</button>
            </div>
            <div class="space-y-2">
                <template x-for="(row, idx) in recipes" :key="idx">
                    <div class="flex items-center gap-2">
                        <select :name="`recipes[${idx}][inventory_item_id]`" x-model="row.inventory_item_id" class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                            <option value="">-- {{ __('inventory.item_name') }} --</option>
                            @foreach($inventoryItems as $inv)
                                <option value="{{ $inv->id }}">{{ $inv->name }} ({{ $inv->unit }})</option>
                            @endforeach
                        </select>
                        <input type="number" step="0.01" min="0" :name="`recipes[${idx}][quantity_used]`" x-model="row.quantity_used"
                               class="w-28 rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
                        <button type="button" @click="recipes.splice(idx, 1)" class="text-rose-600 px-2">&times;</button>
                    </div>
                </template>
            </div>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium">{{ __('app.save') }}</button>
            <a href="{{ route('services.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">{{ __('app.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
