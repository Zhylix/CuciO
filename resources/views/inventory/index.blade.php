@extends('layouts.app')

@section('title', __('app.inventory'))

@section('content')
<div class="space-y-4">
    <div class="flex justify-end">
        <a href="{{ route('inventory-items.create') }}" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium">
            + {{ __('app.create') }}
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('inventory.sku') }}</th>
                    <th class="px-4 py-3">{{ __('inventory.item_name') }}</th>
                    <th class="px-4 py-3">{{ __('inventory.supplier') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('inventory.current_stock') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('inventory.min_stock') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('inventory.unit_cost') }}</th>
                    <th class="px-4 py-3">{{ __('app.status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs">{{ $item->sku }}</td>
                        <td class="px-4 py-3 font-medium">{{ $item->name }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $item->supplier?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right font-semibold">{{ $item->current_stock }} {{ $item->unit }}</td>
                        <td class="px-4 py-3 text-right text-slate-500">{{ $item->min_stock }} {{ $item->unit }}</td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\Currency::idr($item->unit_cost) }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $item->isLowStock() ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ $item->isLowStock() ? __('inventory.low_stock') : __('inventory.in_stock') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            <a href="{{ route('inventory-items.history', $item) }}" class="text-xs text-slate-600 hover:underline">{{ __('inventory.item_history') }}</a>
                            <a href="{{ route('inventory-items.edit', $item) }}" class="text-xs text-sky-600 hover:underline">{{ __('app.edit') }}</a>
                            @can('delete', $item)
                                <form action="{{ route('inventory-items.destroy', $item) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">{{ __('app.delete') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $items->links() }}</div>
    </div>
</div>
@endsection
