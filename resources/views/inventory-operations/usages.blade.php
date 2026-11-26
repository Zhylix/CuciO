@extends('layouts.app')

@section('title', __('inventory.usages'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h2 class="font-semibold text-slate-800 mb-4">{{ __('app.create') }}</h2>
        <form action="{{ route('inventory-usages.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('app.date') }} *</label>
                <input type="date" name="usage_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('inventory.item_name') }} *</label>
                <select name="inventory_item_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($items as $item)
                        <option value="{{ $item->id }}">{{ $item->name }} ({{ $item->current_stock }} {{ $item->unit }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('pos.quantity') }} *</label>
                <input type="number" step="0.01" min="0.01" name="quantity" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs text-slate-600 mb-1">{{ __('app.notes') }}</label>
                <input type="text" name="notes" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('app.date') }}</th>
                    <th class="px-4 py-3">{{ __('inventory.item_name') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('pos.quantity') }}</th>
                    <th class="px-4 py-3">{{ __('app.notes') }}</th>
                    <th class="px-4 py-3">{{ __('app.users') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($usages as $usage)
                    <tr>
                        <td class="px-4 py-3 text-slate-500">{{ $usage->usage_date?->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 font-medium">{{ $usage->inventoryItem?->name }}</td>
                        <td class="px-4 py-3 text-right text-rose-600 font-semibold">-{{ $usage->quantity }} {{ $usage->inventoryItem?->unit }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $usage->notes ?? '-' }}</td>
                        <td class="px-4 py-3 text-xs text-slate-500">{{ $usage->user?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $usages->links() }}</div>
    </div>
</div>
@endsection
