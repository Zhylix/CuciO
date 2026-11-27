@props([
    'striped' => false,
    'loading' => false,
])

@php
    $tableHtml = $slot->toHtml();
    $headers = [];

    if (preg_match('/<thead\b[^>]*>(.*?)<\/thead>/is', $tableHtml, $theadMatch)) {
        if (preg_match_all('/<th\b[^>]*>(.*?)<\/th>/is', $theadMatch[1], $thMatches)) {
            foreach ($thMatches[1] as $thContent) {
                $headers[] = trim(html_entity_decode(strip_tags($thContent), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
        }
    }

    if ($headers !== []) {
        $tableHtml = preg_replace_callback('/<tbody\b[^>]*>.*?<\/tbody>/is', function (array $tbodyMatch) use ($headers): string {
            return preg_replace_callback('/<tr\b[^>]*>.*?<\/tr>/is', function (array $trMatch) use ($headers): string {
                $colIdx = 0;

                return preg_replace_callback('/<td\b([^>]*)>/i', function (array $tdMatch) use ($headers, &$colIdx): string {
                    $attrs = $tdMatch[1];
                    $idx = $colIdx++;
                    if (stripos($attrs, 'colspan') !== false || stripos($attrs, 'data-label') !== false) {
                        return $tdMatch[0];
                    }
                    $label = $headers[$idx] ?? '';
                    $escaped = e($label);

                    return "<td{$attrs} data-label=\"{$escaped}\">";
                }, $trMatch[0]);
            }, $tbodyMatch[0]);
        }, $tableHtml) ?? $tableHtml;
    }
@endphp

<div {{ $attributes->merge(['class' => 'bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden']) }}>
    @isset($header)
        <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            {{ $header }}
        </div>
    @endisset

    @if($loading)
        <div class="p-4 space-y-3" aria-busy="true" aria-label="{{ __('app.loading') ?? 'Memuat data...' }}">
            @for($i = 0; $i < 4; $i++)
                <div class="h-12 rounded-lg skeleton-shimmer"></div>
            @endfor
        </div>
    @endif

    <div class="overflow-x-auto scrollbar-thin focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
         tabindex="0"
         role="region"
         aria-label="Tabel data"
         x-data="{
            applyLabels() {
                const tbl = this.$el.querySelector('table');
                if (!tbl) return;
                const headers = Array.from(tbl.querySelectorAll('thead th')).map(th => th.textContent.trim());
                tbl.querySelectorAll('tbody tr').forEach(tr => {
                    const tds = tr.querySelectorAll('td');
                    if (tds.length === 1 && tds[0].hasAttribute('colspan')) return;
                    tds.forEach((td, i) => {
                        if (!td.hasAttribute('data-label') && headers[i] !== undefined) {
                            td.setAttribute('data-label', headers[i]);
                        }
                    });
                });
            }
         }"
         x-init="
            const tbody = $el.querySelector('tbody');
            if (tbody && typeof MutationObserver !== 'undefined') {
                new MutationObserver(() => applyLabels()).observe(tbody, { childList: true, subtree: true });
            }
         ">
        <table @class([
            'responsive-table w-full text-left text-sm border-collapse',
            '[&_thead]:bg-slate-50/90 [&_thead]:border-b [&_thead]:border-slate-200/80',
            '[&_th]:px-4 [&_th]:py-3 [&_th]:text-xs [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-slate-500 [&_th]:whitespace-nowrap',
            '[&_tbody]:divide-y [&_tbody]:divide-slate-100',
            '[&_td]:px-4 [&_td]:py-3 [&_td]:text-slate-700 [&_td]:align-middle',
            '[&_tbody_tr]:transition-colors [&_tbody_tr:hover]:bg-slate-50/70',
            '[&_tbody_tr:nth-child(even)]:bg-slate-50/35' => $striped,
        ])>
            {!! $tableHtml !!}
        </table>
    </div>

    @isset($pagination)
        <div class="mobile-pagination px-4 sm:px-5 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $pagination }}
        </div>
    @endisset
</div>
