@extends('layouts.app')

@section('title', __('app.users'))

@section('content')
<div class="space-y-4">
    <div class="flex justify-end">
        <x-button :href="route('users.create')" size="sm">
            <x-icon name="plus" class="w-4 h-4" />
            <span>{{ __('app.create') }}</span>
        </x-button>
    </div>

    <x-table>
        <thead>
            <tr>
                <th>{{ __('app.name') }}</th>
                <th>{{ __('app.email') }}</th>
                <th>{{ __('app.role') }}</th>
                <th>{{ __('app.language') }}</th>
                <th>{{ __('app.status') }}</th>
                <th class="text-right">{{ __('app.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $staff)
                <tr>
                    <td class="font-medium text-slate-900">{{ $staff->name }}</td>
                    <td class="text-slate-600">{{ $staff->email }}</td>
                    <td>{{ __('app.roles.' . ($staff->getRoleNames()->first() ?? 'cashier')) }}</td>
                    <td class="uppercase font-mono text-xs">{{ $staff->locale }}</td>
                    <td>
                        <x-badge :variant="$staff->is_active ? 'success' : 'neutral'" size="sm" dot>
                            {{ $staff->is_active ? __('app.active') : __('app.inactive') }}
                        </x-badge>
                    </td>
                    <td class="text-right space-x-2">
                        @can('update', $staff)
                            <a href="{{ route('users.edit', $staff) }}" class="text-xs font-medium text-brand-700 hover:text-brand-800 hover:underline">{{ __('app.edit') }}</a>
                        @endcan
                        @can('delete', $staff)
                            <form action="{{ route('users.destroy', $staff) }}" method="POST" class="inline" data-confirm="{{ __('app.confirm_delete') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-[44px] lg:min-h-0 px-2 lg:px-0 inline-flex items-center text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline cursor-pointer">{{ __('app.delete') }}</button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <x-empty-state icon="users" :title="__('app.no_data')" />
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($users->hasPages())
            <x-slot:pagination>{{ $users->links() }}</x-slot:pagination>
        @endif
    </x-table>
</div>
@endsection
