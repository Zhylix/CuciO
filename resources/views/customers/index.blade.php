@extends('layouts.app')

@section('title', __('app.customers'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('customers.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="name" :label="__('app.name')" :value="old('name')" required />
            <x-input name="phone" type="tel" inputmode="tel" :label="__('app.phone')" :value="old('phone')" />
            <x-input name="plate_number" :label="__('pos.plate_number')" :value="old('plate_number')"
                     placeholder="B 1234 XYZ"
                     pattern="[A-Za-z]{1,2}\s?[0-9]{1,4}\s?[A-Za-z]{0,3}"
                     maxlength="15" autocapitalize="characters"
                     class="uppercase font-mono" />
            <x-select name="vehicle_type_id" :label="__('pos.vehicle_type')">
                <option value="">-</option>
                @foreach($vehicleTypes as $vt)
                    <option value="{{ $vt->id }}" @selected(old('vehicle_type_id') == $vt->id)>{{ $vt->name }}</option>
                @endforeach
            </x-select>
            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('app.name') }}</th>
                    <th>{{ __('app.phone') }}</th>
                    <th>{{ __('pos.plate_number') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                    <tr>
                        <td class="font-medium text-slate-900">{{ $customer->name }}</td>
                        <td class="tabular-nums">{{ $customer->phone ?? '-' }}</td>
                        <td class="font-mono text-xs">{{ $customer->plate_number ?? '-' }}</td>
                        <td class="text-right">
                            @if(auth()->user()->hasAnyRole(['owner', 'manager']))
                                <form action="{{ route('customers.destroy', $customer) }}" method="POST" data-confirm="{{ __('app.confirm_delete') }}">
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
                            <x-empty-state icon="users" :title="__('pos.no_customers_yet')" :description="__('pos.add_first_customer_hint')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($customers->hasPages())
                <x-slot:pagination>{{ $customers->links() }}</x-slot:pagination>
            @endif
        </x-table>
    </div>
</div>
@endsection
