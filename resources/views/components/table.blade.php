@props([
    'striped' => false,
])

<div {{ $attributes->merge(['class' => 'bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden']) }}>
    @isset($header)
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            {{ $header }}
        </div>
    @endisset

    <div class="overflow-x-auto scrollbar-thin">
        <table @class([
            'w-full text-left text-sm border-collapse',
            '[&_thead]:bg-slate-50/90 [&_thead]:border-b [&_thead]:border-slate-200/80',
            '[&_th]:px-4 [&_th]:py-3 [&_th]:text-xs [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-slate-500 [&_th]:whitespace-nowrap',
            '[&_tbody]:divide-y [&_tbody]:divide-slate-100',
            '[&_td]:px-4 [&_td]:py-3 [&_td]:text-slate-700 [&_td]:align-middle',
            '[&_tbody_tr]:transition-colors [&_tbody_tr:hover]:bg-slate-50/70',
            '[&_tbody_tr:nth-child(even)]:bg-slate-50/35' => $striped,
        ])>
            {{ $slot }}
        </table>
    </div>

    @isset($pagination)
        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $pagination }}
        </div>
    @endisset
</div>
