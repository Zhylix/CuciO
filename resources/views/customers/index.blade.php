@extends('layouts.app')

@section('title', __('app.customers'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-semibold text-slate-800 mb-4">{{ __('app.create') }}</h2>
        <form action="{{ route('customers.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('app.name') }} *</label>
                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('app.phone') }}</label>
                <input type="text" name="phone" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('pos.plate_number') }}</label>
                <input type="text" name="plate_number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('pos.vehicle_type') }}</label>
                <select name="vehicle_type_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">-</option>
                    @foreach($vehicleTypes as $vt)
                        <option value="{{ $vt->id }}">{{ $vt->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('app.name') }}</th>
                    <th class="px-4 py-3">{{ __('app.phone') }}</th>
                    <th class="px-4 py-3">{{ __('pos.plate_number') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($customers as $customer)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $customer->name }}</td>
                        <td class="px-4 py-3">{{ $customer->phone ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $customer->plate_number ?? '-' }}</td>
                        <td class="px-4 py-3 text-right">
                            @if(auth()->user()->hasAnyRole(['owner', 'manager']))
                                <form action="{{ route('customers.destroy', $customer) }}" method="POST" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">{{ __('app.delete') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $customers->links() }}</div>
    </div>
</div>
@endsection
