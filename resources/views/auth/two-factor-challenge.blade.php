<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>2FA Verification — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-sm bg-white rounded-2xl shadow-sm border border-slate-200 p-8 space-y-4">
        <h1 class="text-lg font-bold text-slate-900">Two-Factor Verification</h1>
        <p class="text-xs text-slate-500">Enter the 6-digit code from your authenticator app.</p>

        @if($errors->any())
            <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('two-factor.verify') }}" method="POST" class="space-y-4">
            @csrf
            <input type="text" name="code" maxlength="6" required autofocus placeholder="000000"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-center font-mono text-lg tracking-widest">
            <button type="submit" class="w-full rounded-lg bg-sky-600 hover:bg-sky-700 text-white font-semibold py-2.5 text-sm">
                Verify
            </button>
        </form>
    </div>
</body>
</html>
