@extends('layouts.app')

@section('title', __('app.my_profile'))

@section('content')
<div class="max-w-3xl space-y-6">
    <!-- Profile Information -->
    <x-card :title="__('app.profile_info')">
        <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <x-input name="name" :label="__('app.name')" :value="old('name', $user->name)" required />
                <x-input name="email" type="email" :label="__('app.email')" :value="old('email', $user->email)" required />
                <x-input name="phone" type="tel" inputmode="tel" :label="__('app.phone')" :value="old('phone', $user->phone)" />
                <x-select name="locale" :label="__('app.language')" required>
                    <option value="id" @selected(old('locale', $user->locale) === 'id')>{{ __('app.indonesian') }}</option>
                    <option value="en" @selected(old('locale', $user->locale) === 'en')>{{ __('app.english') }}</option>
                </x-select>
            </div>

            <x-input name="current_password" type="password"
                     :label="__('app.current_password')"
                     :hint="__('app.email_change_password_hint')"
                     wrapperClass="sm:w-1/2" />

            <div class="pt-2">
                <x-button type="submit">{{ __('app.save') }}</x-button>
            </div>
        </form>
    </x-card>

    <!-- Change Password -->
    <x-card :title="__('app.change_password')">
        <form action="{{ route('profile.password.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-input name="current_password" type="password" :label="__('app.current_password')" required />
                <x-input name="password" type="password" :label="__('app.new_password')" required minlength="8" />
                <x-input name="password_confirmation" type="password" :label="__('app.confirm_new_password')" required minlength="8" />
            </div>

            <div class="pt-2">
                <x-button type="submit" variant="dark">{{ __('app.change_password') }}</x-button>
            </div>
        </form>
    </x-card>

    <!-- Two-Factor Authentication Link -->
    <x-card>
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">{{ __('app.two_factor_security') }}</h2>
                <p class="text-xs text-slate-500 mt-1 flex items-center gap-2">
                    <span>{{ __('app.status') }}:</span>
                    <x-badge :variant="$user->hasTwoFactorEnabled() ? 'success' : 'neutral'" size="sm" dot>
                        {{ $user->hasTwoFactorEnabled() ? __('app.active') : __('app.inactive') }}
                    </x-badge>
                </p>
            </div>
            <x-button :href="route('two-factor.settings')" variant="secondary" size="sm">
                {{ __('app.two_factor_manage') }}
            </x-button>
        </div>
    </x-card>
</div>
@endsection
