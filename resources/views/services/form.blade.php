@extends('layouts.app')

@section('title', $service->exists ? __('app.edit') . ' ' . $service->name : __('app.create') . ' ' . __('app.services'))

@section('content')
@php
    $initialRecipes = old('recipes', $service->recipes->map(fn($r) => [
        'inventory_item_id' => $r->inventory_item_id,
        'quantity_used' => $r->quantity_used,
    ])->values()->all());
@endphp
<div class="max-w-2xl" x-data="{ recipes: @js($initialRecipes), isAddon: @js((bool) old('is_addon', $service->is_addon)) }">
    <x-card :title="$service->exists ? __('app.edit') . ' ' . $service->name : __('app.create') . ' ' . __('app.services')">
        <form action="{{ $service->exists ? route('services.update', $service) : route('services.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @if($service->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="name" :label="__('app.name')" :value="old('name', $service->name)" required />
                <x-input name="code" :label="__('app.code')" :value="old('code', $service->code)" class="uppercase font-mono" required />

                <x-select name="vehicle_type_id" :label="__('pos.vehicle_type')">
                    <option value="">{{ __('app.all') }}</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}" @selected(old('vehicle_type_id', $service->vehicle_type_id) == $vt->id)>{{ $vt->name }}</option>
                    @endforeach
                </x-select>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('pos.unit_price') }} (Rp) <span x-show="isAddon" class="text-rose-500">*</span></label>
                    <template x-if="isAddon">
                        <div>
                            <x-rupiah-input name="price" :value="old('price', $service->price)" required />
                            @if($service->exists && ! auth()->user()->isOwner())
                                <p class="text-xs text-amber-600 mt-1">{{ __('app.price_request_submitted') }}</p>
                            @endif
                        </div>
                    </template>
                    <template x-if="!isAddon">
                        <div>
                            <input type="hidden" name="price" value="0">
                            <div class="min-h-[44px] lg:min-h-0 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 lg:py-2 text-xs text-slate-600 flex items-center">
                                {{ __('pos.price_included_in_vehicle_type') }}
                            </div>
                        </div>
                    </template>
                </div>

                <x-input name="estimated_minutes" type="number" label="Minutes" :value="old('estimated_minutes', $service->estimated_minutes)" min="5" required />

                @if($service->exists && ! auth()->user()->isOwner())
                    <x-input name="price_change_reason" :label="__('app.reason')" :value="old('price_change_reason')" />
                @endif
            </div>

            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_addon" value="1" x-model="isAddon" @checked(old('is_addon', $service->is_addon)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>{{ __('pos.addons') }}</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>{{ __('app.active') }}</span>
                </label>
            </div>

            <x-image-upload name="image" :current-url="$service->image_url" />

            <!-- Recipes -->
            <div class="border-t border-slate-100 pt-4">
                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs font-semibold uppercase tracking-wider text-slate-600">{{ __('inventory.recipe') }}</label>
                    <button type="button" @click="recipes.push({ inventory_item_id: '', quantity_used: 1 })"
                            class="min-h-[44px] lg:min-h-0 px-2 text-xs font-semibold text-brand-700 hover:text-brand-800 hover:underline cursor-pointer">+ {{ __('app.add') }}</button>
                </div>
                <div class="space-y-2">
                    <template x-for="(row, idx) in recipes" :key="idx">
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                            <select :name="`recipes[${idx}][inventory_item_id]`" x-model="row.inventory_item_id"
                                    class="w-full sm:flex-1 min-h-[44px] sm:min-h-0 rounded-lg border border-slate-300 bg-white px-3 py-2 sm:py-1.5 text-base sm:text-sm text-slate-900 focus:outline-none focus:ring-2 focus:border-brand-500 focus:ring-brand-500/20">
                                <option value="">-- {{ __('inventory.item_name') }} --</option>
                                @foreach($inventoryItems as $inv)
                                    <option value="{{ $inv->id }}">{{ $inv->name }} ({{ $inv->unit }})</option>
                                @endforeach
                            </select>
                            <input type="number" inputmode="decimal" step="0.01" min="0" :name="`recipes[${idx}][quantity_used]`" x-model="row.quantity_used"
                                   class="flex-1 sm:flex-initial sm:w-28 min-h-[44px] sm:min-h-0 rounded-lg border border-slate-300 bg-white px-3 py-2 sm:py-1.5 text-base sm:text-sm tabular-nums focus:outline-none focus:ring-2 focus:border-brand-500 focus:ring-brand-500/20">
                            <button type="button" @click="recipes.splice(idx, 1)" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg text-rose-600 hover:text-rose-700 hover:bg-rose-50 active:bg-rose-100 cursor-pointer" aria-label="Remove">&times;</button>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <x-button type="submit">{{ __('app.save') }}</x-button>
                <x-button :href="route('services.index')" variant="secondary">{{ __('app.cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
