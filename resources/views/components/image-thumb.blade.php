@props([
    'src' => null,
    'alt' => '',
    'size' => 'h-10 w-10',
])

@if($src)
    <img src="{{ $src }}"
         alt="{{ $alt }}"
         loading="lazy"
         {{ $attributes->merge(['class' => "{$size} rounded-lg object-cover border border-slate-200 bg-slate-100 shrink-0"]) }}>
@else
    <div {{ $attributes->merge(['class' => "{$size} rounded-lg border border-slate-200 bg-slate-100 text-slate-400 flex items-center justify-center shrink-0"]) }}>
        <svg class="w-1/2 h-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                  d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
        </svg>
    </div>
@endif
