@props([
    'title' => null,
    'subtitle' => null,
    'padding' => true,
])

<div {{ $attributes->merge(['class' => 'bg-surface rounded-xl border border-slate-200/80 shadow-xs']) }}>
    @if($title || isset($header) || isset($actions))
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-4">
            @isset($header)
                {{ $header }}
            @else
                <div class="flex-1 min-w-0">
                    @if($title)
                        <h2 class="text-sm font-semibold text-slate-900 truncate">{{ $title }}</h2>
                    @endif
                    @if($subtitle)
                        <p class="text-xs text-slate-500 mt-0.5">{{ $subtitle }}</p>
                    @endif
                </div>
            @endisset

            @isset($actions)
                <div class="shrink-0 flex items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div @class(['p-5' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100 rounded-b-xl">
            {{ $footer }}
        </div>
    @endisset
</div>
