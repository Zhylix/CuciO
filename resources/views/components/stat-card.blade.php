@props([
    'label',
    'value',
    'icon' => 'banknotes',
    'accent' => 'brand',
    'hint' => null,
])

@php
    $accents = [
        'brand' => 'bg-brand-50 text-brand-600',
        'indigo' => 'bg-indigo-50 text-indigo-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
    $accentClass = $accents[$accent] ?? $accents['brand'];
@endphp

<x-card {{ $attributes }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="text-xs font-medium text-slate-500 truncate">{{ $label }}</div>
            <div class="text-2xl font-bold text-slate-900 tabular-nums mt-1 tracking-tight truncate">
                {{ $value }}
            </div>
            @if($hint)
                <div class="text-xs text-slate-500 mt-1">{{ $hint }}</div>
            @endif
        </div>
        <div class="h-9 w-9 rounded-lg flex items-center justify-center shrink-0 {{ $accentClass }}">
            <x-icon :name="$icon" class="w-5 h-5" />
        </div>
    </div>

    @if(trim($slot) !== '')
        <div class="pt-3 mt-3 border-t border-slate-100 text-xs">
            {{ $slot }}
        </div>
    @endif
</x-card>
