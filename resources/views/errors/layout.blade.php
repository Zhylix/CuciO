<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — {{ __('app.app_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-surface-muted text-slate-900 antialiased min-h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full bg-surface rounded-2xl border border-slate-200/80 shadow-xs p-8 text-center">
        <div class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-brand-50 text-brand-600 font-extrabold text-lg mb-4">
            @yield('code')
        </div>
        <h1 class="text-xl font-bold text-slate-900 tracking-tight">@yield('title')</h1>
        <p class="text-sm text-slate-500 mt-2 leading-relaxed">@yield('message')</p>

        <div class="mt-6 flex items-center justify-center gap-3">
            <x-button :href="url()->previous()" variant="secondary" size="sm">
                &larr; Kembali
            </x-button>
            <x-button :href="route('dashboard')" variant="primary" size="sm">
                Ke Dashboard
            </x-button>
        </div>
    </div>
</body>
</html>
