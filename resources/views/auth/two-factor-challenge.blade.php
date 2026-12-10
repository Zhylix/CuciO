<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#0284c7">
    <title>{{ __('auth.two_factor_challenge_title') }} — {{ __('app.app_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh bg-surface-muted flex items-center justify-center p-4 antialiased">
    <div class="w-full max-w-sm bg-surface rounded-2xl shadow-xs border border-slate-200/80 p-5 sm:p-8 space-y-5">
        <div>
            <div class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-brand-50 text-brand-600 mb-3">
                <x-icon name="shield-check" class="w-5 h-5" />
            </div>
            <h1 class="text-lg font-bold text-slate-900 tracking-tight">{{ __('auth.two_factor_challenge_heading') }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ __('auth.two_factor_challenge_subtitle') }}</p>
        </div>

        @if($errors->any())
            <x-alert variant="danger">{{ $errors->first() }}</x-alert>
        @endif

        <form action="{{ route('two-factor.verify') }}" method="POST" class="space-y-4">
            @csrf
            <x-input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus placeholder="000000"
                     class="text-center font-mono text-lg tracking-widest py-2.5" />
            <x-button type="submit" class="w-full py-2.5">{{ __('auth.two_factor_verify') }}</x-button>
        </form>
    </div>
</body>
</html>
