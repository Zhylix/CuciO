@props([
    'icon' => 'inbox',
    'title' => null,
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'py-10 px-4 text-center flex flex-col items-center justify-center']) }}>
    <div class="h-11 w-11 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
        <x-icon :name="$icon" class="w-6 h-6" />
    </div>
    @if($title)
        <p class="text-sm font-semibold text-slate-700">{{ $title }}</p>
    @endif
    @if($description)
        <p class="text-xs text-slate-500 mt-1 max-w-sm">{{ $description }}</p>
    @endif
    @if(trim($slot) !== '')
        <div class="mt-4">
            {{ $slot }}
        </div>
    @endif
</div>
