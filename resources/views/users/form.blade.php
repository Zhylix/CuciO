@extends('layouts.app')

@section('title', $staff->exists ? __('app.edit') . ' ' . $staff->name : __('app.create') . ' ' . __('app.users'))

@section('content')
<div class="max-w-xl">
    <x-card :title="$staff->exists ? __('app.edit') . ' ' . $staff->name : __('app.create') . ' ' . __('app.users')">
        <form action="{{ $staff->exists ? route('users.update', $staff) : route('users.store') }}" method="POST" class="space-y-4">
            @csrf
            @if($staff->exists)
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="name" :label="__('app.name')" :value="old('name', $staff->name)" required />
                <x-input name="email" type="email" :label="__('app.email')" :value="old('email', $staff->email)" required />

                <x-select name="role" :label="__('app.role')" required>
                    @foreach($roles as $role)
                        <option value="{{ $role }}" @selected(old('role', $staff->getRoleNames()->first()) === $role)>{{ __('app.roles.' . $role) }}</option>
                    @endforeach
                </x-select>

                <x-select name="locale" :label="__('app.language')" required>
                    <option value="id" @selected(old('locale', $staff->locale) === 'id')>{{ __('app.indonesian') }}</option>
                    <option value="en" @selected(old('locale', $staff->locale) === 'en')>{{ __('app.english') }}</option>
                </x-select>

                <x-input name="password" type="password" :label="__('app.password')" :required="!$staff->exists" />
                <x-input name="password_confirmation" type="password" :label="__('app.password') . ' (Confirm)'" :required="!$staff->exists" />
            </div>

            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $staff->is_active)) class="rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <span>{{ __('app.active') }}</span>
            </label>

            <div class="flex items-center gap-3 pt-2">
                <x-button type="submit">{{ __('app.save') }}</x-button>
                <x-button :href="route('users.index')" variant="secondary">{{ __('app.cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
