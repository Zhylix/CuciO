@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $styles = [
        'info' => 'bg-sky-50 border-sky-200 text-sky-900',
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
        'warning' => 'bg-amber-50 border-amber-300 text-amber-900',
        'danger' => 'bg-rose-50 border-rose-200 text-rose-900',
    ];

    $iconColors = [
        'info' => 'text-sky-600',
        'success' => 'text-emerald-600',
        'warning' => 'text-amber-600',
        'danger' => 'text-rose-600',
    ];

    $icons = [
        'info' => 'information-circle',
        'success' => 'check-circle',
        'warning' => 'exclamation-triangle',
        'danger' => 'exclamation-circle',
    ];
@endphp

<div x-data="{ open: true }"
     x-show="open"
     x-transition.opacity.duration.150ms
     {{ $attributes->merge(['class' => 'rounded-xl border px-4 py-3 text-sm flex flex-wrap items-start gap-3 ' . ($styles[$variant] ?? $styles['info'])]) }}>
    <x-icon :name="$icons[$variant] ?? 'information-circle'" class="w-5 h-5 shrink-0 mt-0.5 {{ $iconColors[$variant] ?? $iconColors['info'] }}" />

    <div class="flex-1 min-w-0">
        @if($title)
            <div class="font-semibold">{{ $title }}</div>
        @endif
        <div @class(['mt-0.5 text-xs opacity-90' => $title])>
            {{ $slot }}
        </div>
    </div>

    @isset($actions)
        <div class="shrink-0 flex items-center gap-2">
            {{ $actions }}
        </div>
    @endisset

    @if($dismissible)
        <button type="button" @click="open = false" class="shrink-0 p-1 rounded-md opacity-60 hover:opacity-100 transition cursor-pointer" aria-label="Close">
            <x-icon name="x-mark" class="w-4 h-4" />
        </button>
    @endif
</div>
