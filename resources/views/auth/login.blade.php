@php
    $business = \App\Models\BusinessSetting::current();
    $businessName = filled($business->business_name) ? $business->business_name : __('app.app_name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#0284c7">
    <title>{{ __('app.login') }} — {{ $businessName }}</title>
    @if($business->logo_url)
        <link rel="icon" href="{{ $business->logo_url }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-surface-muted flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-md bg-surface rounded-2xl shadow-sm border border-slate-200/80 p-5 sm:p-8">
        <div class="flex items-center justify-between mb-6">
            <div class="flex items-center gap-3">
                @if($business->logo_url)
                    <img src="{{ $business->logo_url }}" alt="{{ $businessName }}" class="h-10 w-10 rounded-xl object-contain shrink-0">
                @else
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-700 text-white text-sm font-extrabold shadow-xs">CO</span>
                @endif
                <div>
                    <h1 class="text-lg font-bold text-slate-900 tracking-tight">{{ $businessName }}</h1>
                    <p class="text-xs text-slate-500">{{ __('app.internal_only') }}</p>
                </div>
            </div>
            <form action="{{ route('locale.update') }}" method="POST">
                @csrf
                <select name="locale" onchange="this.form.submit()" aria-label="{{ __('app.language') }}"
                        class="min-h-[44px] text-base sm:text-xs rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-brand-500/20 focus:border-brand-500 cursor-pointer">
                    <option value="id" @selected(app()->getLocale() === 'id')>ID</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                </select>
            </form>
        </div>

        @if($errors->any())
            <x-alert variant="danger" class="mb-4">
                {{ $errors->first() }}
            </x-alert>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
            @csrf
            <x-input
                type="email"
                name="email"
                :label="__('app.email')"
                :value="old('email')"
                required
                autofocus
            />

            <x-input
                type="password"
                name="password"
                :label="__('app.password')"
                required
            />

            <div class="flex items-center min-h-[44px]">
                <input type="checkbox" name="remember" id="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                <label for="remember" class="ml-2.5 text-sm text-slate-600 cursor-pointer">{{ __('app.remember_me') }}</label>
            </div>

            <x-button type="submit" variant="primary" size="lg" class="w-full">
                {{ __('app.sign_in') }}
            </x-button>
        </form>
    </div>
</body>
</html>
