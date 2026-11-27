@props([
    'name',
    'title' => null,
    'maxWidth' => 'md',
])

@php
    $widths = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-lg',
        'lg' => 'sm:max-w-2xl',
        'xl' => 'sm:max-w-4xl',
    ];
    $maxWidthClass = $widths[$maxWidth] ?? $widths['md'];
@endphp

<div x-data="{ open: false }"
     x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
     x-on:close-modal.window="if (!$event.detail || $event.detail === '{{ $name }}') open = false"
     x-on:keydown.escape.window="open = false"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto p-0 sm:p-4 flex items-end sm:items-center justify-center print:hidden"
     role="dialog"
     aria-modal="true">

    <div x-show="open"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="open = false"
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

    <div x-show="open"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
         class="relative w-full {{ $maxWidthClass }} bg-surface rounded-t-2xl sm:rounded-2xl border border-slate-200/80 shadow-xl overflow-hidden max-h-[90dvh] flex flex-col safe-bottom-bar">

        @if($title || isset($header))
            <div class="px-5 py-3.5 sm:py-4 border-b border-slate-100 flex items-center justify-between gap-4 shrink-0">
                @isset($header)
                    {{ $header }}
                @else
                    <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                @endisset

                <button type="button" @click="open = false" class="shrink-0 min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 active:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition cursor-pointer" aria-label="Close">
                    <x-icon name="x-mark" class="w-5 h-5" />
                </button>
            </div>
        @endif

        <div class="p-5 overflow-y-auto flex-1">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="px-5 py-3.5 bg-slate-50/80 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2.5 shrink-0">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>
