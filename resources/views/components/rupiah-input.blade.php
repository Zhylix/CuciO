@props([
    'name',
    'value' => null,
    'required' => false,
    'placeholder' => 'Rp 0',
    'wrapperClass' => 'w-full',
])

@php
    $normalizedValue = ($value === null || $value === '') ? '' : (int) round((float) $value);
    $initialDisplay = $normalizedValue === '' ? '' : \App\Support\Currency::idr($normalizedValue);
@endphp

<div x-data="rupiahInput(@js($normalizedValue))" class="{{ $wrapperClass }}">
    <input type="hidden" name="{{ $name }}" :value="raw">
    <input type="text"
           inputmode="numeric"
           x-model="display"
           @input="onInput($event)"
           value="{{ $initialDisplay }}"
           placeholder="{{ $placeholder }}"
           @if($required) required @endif
           {{ $attributes->merge(['class' => 'w-full rounded-lg border border-slate-300 px-3 py-2 text-sm']) }}>
</div>
