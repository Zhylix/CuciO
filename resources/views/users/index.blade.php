@extends('layouts.app')

@section('title', __('app.users'))

@section('content')
<div class="space-y-4">
    <div class="flex justify-end">
        <a href="{{ route('users.create') }}" class="px-4 py-2 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-sm font-medium">
            + {{ __('app.create') }}
        </a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">{{ __('app.name') }}</th>
                    <th class="px-4 py-3">{{ __('app.email') }}</th>
                    <th class="px-4 py-3">{{ __('app.role') }}</th>
                    <th class="px-4 py-3">{{ __('app.language') }}</th>
                    <th class="px-4 py-3">{{ __('app.status') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('app.actions') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $staff)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $staff->name }}</td>
                        <td class="px-4 py-3">{{ $staff->email }}</td>
                        <td class="px-4 py-3">{{ __('app.roles.' . ($staff->getRoleNames()->first() ?? 'cashier')) }}</td>
                        <td class="px-4 py-3 uppercase">{{ $staff->locale }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $staff->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ $staff->is_active ? __('app.active') : __('app.inactive') }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2">
                            @can('update', $staff)
                                <a href="{{ route('users.edit', $staff) }}" class="text-xs text-sky-600 hover:underline">{{ __('app.edit') }}</a>
                            @endcan
                            @can('delete', $staff)
                                <form action="{{ route('users.destroy', $staff) }}" method="POST" class="inline" onsubmit="return confirm('{{ __('app.confirm_delete') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-600 hover:underline">{{ __('app.delete') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">{{ __('app.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="p-4 border-t border-slate-100">{{ $users->links() }}</div>
    </div>
</div>
@endsection
