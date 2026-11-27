@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $customClass = (string) $attributes->get('class', '');
    $hasDisplay = preg_match('/\b(hidden|block|inline-block|flex|inline-flex|grid|inline-grid)\b/', $customClass) === 1;
    $displayClass = $hasDisplay ? '' : 'inline-flex ';

    $base = $displayClass . 'items-center justify-center gap-2 font-semibold rounded-lg transition-colors duration-150 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 disabled:opacity-50 disabled:pointer-events-none cursor-pointer';

    $variants = [
        'primary' => 'bg-brand-700 text-white hover:bg-brand-800 active:bg-brand-900 focus-visible:ring-brand-500 shadow-xs',
        'secondary' => 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 active:bg-slate-100 focus-visible:ring-slate-400 shadow-xs',
        'dark' => 'bg-slate-900 text-white hover:bg-slate-800 active:bg-slate-950 focus-visible:ring-slate-700 shadow-xs',
        'success' => 'bg-emerald-700 text-white hover:bg-emerald-800 active:bg-emerald-900 focus-visible:ring-emerald-500 shadow-xs',
        'danger' => 'bg-rose-600 text-white hover:bg-rose-700 active:bg-rose-800 focus-visible:ring-rose-500 shadow-xs',
        'warning' => 'bg-amber-600 text-white hover:bg-amber-700 active:bg-amber-800 focus-visible:ring-amber-500 shadow-xs',
        'ghost' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 active:bg-slate-200 focus-visible:ring-slate-400',
    ];

    $sizes = [
        'xs' => 'min-h-[44px] lg:min-h-0 px-3 py-2 lg:px-2.5 lg:py-1 text-xs',
        'sm' => 'min-h-[44px] lg:min-h-0 px-3.5 py-2 lg:px-3 lg:py-1.5 text-xs',
        'md' => 'min-h-[44px] lg:min-h-0 px-4 py-2.5 lg:py-2 text-sm',
        'lg' => 'min-h-[48px] px-5 py-3 lg:py-2.5 text-base sm:text-sm',
    ];

    $classes = $base . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
