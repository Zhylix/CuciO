@extends('layouts.app')

@section('title', __('app.vehicle_types'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('vehicle-types.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="name" :label="__('app.name')" :value="old('name')" required />
            <x-input name="code" :label="__('app.code')" :value="old('code')" class="uppercase font-mono" required />
            <x-input name="description" :label="__('app.description')" :value="old('description')" />
            <x-button type="submit" class="w-full">{{ __('app.save') }}</x-button>
        </form>
    </x-card>

    <div class="lg:col-span-2">
        <x-table>
            <thead>
                <tr>
                    <th>{{ __('app.code') }}</th>
                    <th>{{ __('app.name') }}</th>
                    <th>{{ __('app.description') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vehicleTypes as $vt)
                    <tr>
                        <td class="font-mono text-xs text-slate-600">{{ $vt->code }}</td>
                        <td class="font-medium text-slate-900">{{ $vt->name }}</td>
                        <td class="text-slate-500">{{ $vt->description ?? '-' }}</td>
                        <td class="text-right">
                            <form action="{{ route('vehicle-types.destroy', $vt) }}" method="POST" data-confirm="{{ __('app.confirm_delete') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-[44px] lg:min-h-0 px-2 lg:px-0 inline-flex items-center text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">
                            <x-empty-state icon="truck" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-table>
    </div>
</div>
@endsection
