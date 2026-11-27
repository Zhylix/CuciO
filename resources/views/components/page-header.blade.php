@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6']) }}>
    <div class="min-w-0">
        @isset($breadcrumbs)
            <div class="mb-1 flex items-center gap-1.5 text-xs text-slate-500">
                {{ $breadcrumbs }}
            </div>
        @endisset

        <h1 class="text-lg sm:text-xl font-bold text-slate-900 tracking-tight truncate">{{ $title }}</h1>

        @if($subtitle)
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="shrink-0 flex flex-wrap items-center gap-2">
            {{ $actions }}
        </div>
    @endisset
</div>
