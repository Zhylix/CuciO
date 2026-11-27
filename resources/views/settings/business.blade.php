@extends('layouts.app')

@section('title', __('app.business_settings'))

@section('content')
<div class="max-w-2xl">
    <x-card :title="__('app.business_settings')" :subtitle="__('app.business_settings_hint')">
        <form action="{{ route('business-settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            <x-image-upload name="logo" :current-url="$setting->logo_url" :label="__('app.website_logo')" />

            <x-input name="business_name" :label="__('app.business_name')"
                     :value="old('business_name', $setting->business_name)"
                     maxlength="120" :placeholder="__('app.app_name')" />

            <x-input name="tagline" :label="__('app.business_tagline')"
                     :value="old('tagline', $setting->tagline)"
                     maxlength="180" />

            <div>
                <label for="address" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ __('app.business_address') }}</label>
                <textarea id="address" name="address" rows="2" maxlength="500"
                          class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:outline-none focus:ring-2 focus:border-brand-500 focus:ring-brand-500/20">{{ old('address', $setting->address) }}</textarea>
            </div>

            <x-input name="phone" type="tel" inputmode="tel" :label="__('app.phone')"
                     :value="old('phone', $setting->phone)"
                     maxlength="40" />

            <x-input name="receipt_footer" :label="__('app.receipt_footer')"
                     :value="old('receipt_footer', $setting->receipt_footer)"
                     maxlength="255" placeholder="Thank you for visiting!" />

            <div class="pt-2">
                <x-button type="submit">{{ __('app.save') }}</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
