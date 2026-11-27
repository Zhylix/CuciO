@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'hint' => null,
    'error' => null,
    'required' => false,
    'wrapperClass' => '',
])

@php
    $resolvedError = $error ?? ($name ? $errors->first($name) : null);
    $inputId = $attributes->get('id') ?? $name;
    $baseClass = 'w-full min-h-[44px] lg:min-h-0 rounded-lg border bg-white px-3 py-2.5 lg:py-2 text-base sm:text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:outline-none focus:ring-2';
    $stateClass = $resolvedError
        ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20'
        : 'border-slate-300 focus:border-brand-500 focus:ring-brand-500/20';
@endphp

<div class="{{ $wrapperClass }}">
    @if($label)
        <label @if($inputId) for="{{ $inputId }}" @endif class="block text-xs font-semibold text-slate-700 mb-1.5">
            {{ $label }}
            @if($required)
                <span class="text-rose-500">*</span>
            @endif
        </label>
    @endif

    <input
        type="{{ $type }}"
        @if($name) name="{{ $name }}" @endif
        @if($inputId) id="{{ $inputId }}" @endif
        @if($required) required @endif
        {{ $attributes->merge(['class' => $baseClass . ' ' . $stateClass]) }}
    >

    @if($resolvedError)
        <p class="mt-1 text-xs text-rose-600">{{ $resolvedError }}</p>
    @elseif($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
