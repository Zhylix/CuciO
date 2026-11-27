@extends('layouts.app')

@section('title', __('nav.expense_categories'))

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <x-card :title="__('app.create')">
        <form action="{{ route('expense-categories.store') }}" method="POST" class="space-y-3">
            @csrf
            <x-input name="name" :label="__('app.name')" :value="old('name')" required />
            <x-input name="code" :label="__('app.code')" :value="old('code')" class="uppercase font-mono" required />
            <x-input name="description" :label="__('app.description')" :value="old('description')" />
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>{{ __('app.active') }}</span>
            </label>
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
                    <th>{{ __('app.status') }}</th>
                    <th class="text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                    <tr>
                        <td class="font-mono text-xs text-slate-600">{{ $category->code }}</td>
                        <td class="font-medium text-slate-900">{{ $category->name }}</td>
                        <td class="text-slate-500">{{ $category->description ?? '-' }}</td>
                        <td>
                            <x-badge :variant="$category->is_active ? 'success' : 'neutral'" size="sm" dot>
                                {{ $category->is_active ? __('app.active') : __('app.inactive') }}
                            </x-badge>
                        </td>
                        <td class="text-right">
                            <form action="{{ route('expense-categories.destroy', $category) }}" method="POST" data-confirm="{{ __('app.confirm_delete') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-[44px] lg:min-h-0 px-2 lg:px-0 inline-flex items-center text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <x-empty-state icon="folder" :title="__('app.no_data')" />
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($categories->hasPages())
                <x-slot:pagination>{{ $categories->links() }}</x-slot:pagination>
            @endif
        </x-table>
    </div>
</div>
@endsection
