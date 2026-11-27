@extends('layouts.app')

@section('title', __('app.suppliers'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('suppliers.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="name" :label="__('app.name')" :value="old('name')" required />
            <x-input name="contact_person" :label="__('inventory.contact_person')" :value="old('contact_person')" />
            <x-input name="phone" type="tel" inputmode="tel" :label="__('app.phone')" :value="old('phone')" />
            <x-input name="address" :label="__('inventory.address')" :value="old('address')" />
            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('app.name') }}</th>
                    <th>{{ __('inventory.contact_person') }}</th>
                    <th>{{ __('app.phone') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($suppliers as $supplier)
                    <tr>
                        <td class="font-medium text-slate-900">{{ $supplier->name }}</td>
                        <td>{{ $supplier->contact_person ?? '-' }}</td>
                        <td class="tabular-nums">{{ $supplier->phone ?? '-' }}</td>
                        <td class="text-right">
                            @if(auth()->user()->hasAnyRole(['owner', 'manager']))
                                <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" data-confirm="{{ __('app.confirm_delete') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state icon="building-storefront" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    </div>
</div>
@endsection
