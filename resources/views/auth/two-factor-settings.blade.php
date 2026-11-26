@extends('layouts.app')

@section('title', 'Two-Factor Authentication (2FA)')

@section('content')
<div class="max-w-lg bg-white rounded-xl border border-slate-200 p-6 space-y-5">
    <div>
        <h2 class="text-lg font-bold text-slate-900">Two-Factor Authentication (Owner)</h2>
        <p class="text-xs text-slate-500 mt-1">Optional TOTP authentication via Google Authenticator / Authy.</p>
    </div>

    @if($user->hasTwoFactorEnabled())
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 p-4 text-sm text-emerald-800">
            2FA is currently <strong>Enabled</strong>.
        </div>
        <form action="{{ route('two-factor.disable') }}" method="POST">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 text-white text-sm font-medium">Disable 2FA</button>
        </form>
    @else
        <div class="rounded-lg bg-slate-50 border border-slate-200 p-4 space-y-2 text-sm">
            <div>1. Add this secret key to your authenticator app:</div>
            <div class="font-mono font-bold text-base tracking-widest bg-white border border-slate-300 rounded px-3 py-2 text-center">
                {{ $pendingSecret }}
            </div>
            <div class="text-xs text-slate-500 break-all">URI: {{ $provisioningUri }}</div>
        </div>

        <form action="{{ route('two-factor.enable') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">2. Enter 6-digit code to confirm *</label>
                <input type="text" name="code" maxlength="6" required placeholder="123456"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-mono tracking-widest">
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-sky-600 text-white text-sm font-medium">Enable 2FA</button>
        </form>
    @endif
</div>
@endsection
