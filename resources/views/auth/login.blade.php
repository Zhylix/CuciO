<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('app.login') }} — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-sm border border-slate-200 p-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ __('app.app_name') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('app.internal_only') }}</p>
            </div>
            <form action="{{ route('locale.update') }}" method="POST">
                @csrf
                <select name="locale" onchange="this.form.submit()" class="text-xs rounded-lg border-slate-300 bg-slate-50 px-2 py-1">
                    <option value="id" @selected(app()->getLocale() === 'id')>ID</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                </select>
            </form>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.attempt') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.email') }}</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:ring-sky-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">{{ __('app.password') }}</label>
                <input type="password" name="password" required
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-sky-500 focus:ring-sky-500">
            </div>

            <div class="flex items-center">
                <input type="checkbox" name="remember" id="remember" value="1" class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                <label for="remember" class="ml-2 text-sm text-slate-600">{{ __('app.remember_me') }}</label>
            </div>

            <button type="submit" class="w-full rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold py-2.5 text-sm transition">
                {{ __('app.sign_in') }}
            </button>
        </form>
    </div>
</body>
</html>
