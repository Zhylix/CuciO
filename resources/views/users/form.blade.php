@extends('layouts.app')

@section('title', $staff->exists ? __('app.edit') . ' ' . $staff->name : __('app.create') . ' ' . __('app.users'))

@section('content')
<div class="max-w-xl bg-white rounded-xl border border-slate-200 p-6">
    <form action="{{ $staff->exists ? route('users.update', $staff) : route('users.store') }}" method="POST" class="space-y-4">
        @csrf
        @if($staff->exists)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.name') }} *</label>
                <input type="text" name="name" value="{{ old('name', $staff->name) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.email') }} *</label>
                <input type="email" name="email" value="{{ old('email', $staff->email) }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.role') }} *</label>
                <select name="role" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach($roles as $role)
                        <option value="{{ $role }}" @selected(old('role', $staff->getRoleNames()->first()) === $role)>{{ __('app.roles.' . $role) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.language') }} *</label>
                <select name="locale" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="id" @selected(old('locale', $staff->locale) === 'id')>{{ __('app.indonesian') }}</option>
                    <option value="en" @selected(old('locale', $staff->locale) === 'en')>{{ __('app.english') }}</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.password') }} {{ $staff->exists ? '' : '*' }}</label>
                <input type="password" name="password" {{ $staff->exists ? '' : 'required' }} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ __('app.password') }} (Confirm)</label>
                <input type="password" name="password_confirmation" {{ $staff->exists ? '' : 'required' }} class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $staff->is_active)) class="rounded border-slate-300">
            <span>{{ __('app.active') }}</span>
        </label>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">{{ __('app.save') }}</button>
            <a href="{{ route('users.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm">{{ __('app.cancel') }}</a>
        </div>
    </form>
</div>
@endsection
