@extends('layouts.app')

@section('title', __('auth.two_factor_title'))

@section('content')
<div class="max-w-lg">
    <x-card :title="__('auth.two_factor_owner_heading')" :subtitle="__('auth.two_factor_subtitle')">
        <div class="space-y-5">
            @if($user->hasTwoFactorEnabled())
                <x-alert variant="success">
                    {{ __('auth.two_factor_enabled_status') }} <strong>{{ __('auth.two_factor_enabled_badge') }}</strong>.
                </x-alert>
                <form action="{{ route('two-factor.disable') }}" method="POST" class="space-y-4">
                    @csrf
                    <x-input type="password" name="current_password" :label="__('app.current_password')" required autocomplete="current-password" />
                    <x-input name="code" :label="__('auth.two_factor_step_confirm')"
                             maxlength="6" required placeholder="123456"
                             class="font-mono tracking-widest" />
                    <x-button type="submit" variant="danger">{{ __('auth.two_factor_disable') }}</x-button>
                </form>
            @else
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-3 text-sm">
                    <div class="text-slate-700 font-medium">{{ __('auth.two_factor_step_scan') }}</div>
                    @if(!empty($qrCodeSvg))
                        <div class="flex justify-center py-2">
                            <div class="inline-block rounded-xl bg-white p-3 border border-slate-200 shadow-xs">
                                {!! $qrCodeSvg !!}
                            </div>
                        </div>
                    @endif
                    <div class="text-xs text-slate-500">{{ __('auth.two_factor_manual_key') }}</div>
                    <div class="font-mono font-bold text-base tracking-widest bg-white border border-slate-200 rounded-lg px-3 py-2 text-center select-all">
                        {{ $pendingSecret }}
                    </div>
                </div>

                <form action="{{ route('two-factor.enable') }}" method="POST" class="space-y-4">
                    @csrf
                    <x-input type="password" name="current_password" :label="__('app.current_password')" required autocomplete="current-password" />
                    <x-input name="code" :label="__('auth.two_factor_step_confirm')"
                             maxlength="6" required placeholder="123456"
                             class="font-mono tracking-widest" />
                    <x-button type="submit">{{ __('auth.two_factor_enable') }}</x-button>
                </form>
            @endif
        </div>
    </x-card>
</div>
@endsection
