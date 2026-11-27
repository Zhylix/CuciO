@php
    $items = [
        ['label' => __('nav.dashboard'), 'group' => 'Menu', 'url' => route('dashboard')],
    ];

    if (auth()->user()->can('pos.access')) {
        $items[] = ['label' => __('nav.pos'), 'group' => 'Operasional', 'url' => route('pos.index')];
    }
    if (auth()->user()->can('transactions.view')) {
        $items[] = ['label' => __('nav.transactions'), 'group' => 'Operasional', 'url' => route('transactions.index')];
    }
    if (auth()->user()->can('customers.manage')) {
        $items[] = ['label' => __('nav.customers'), 'group' => 'Operasional', 'url' => route('customers.index')];
    }
    if (auth()->user()->can('services.manage')) {
        $items[] = ['label' => __('nav.services'), 'group' => __('nav.services'), 'url' => route('services.index')];
        $items[] = ['label' => __('nav.service_prices'), 'group' => __('nav.services'), 'url' => route('service-prices.index')];
        $items[] = ['label' => __('nav.price_requests'), 'group' => __('nav.services'), 'url' => route('price-requests.index')];
        $items[] = ['label' => __('nav.vehicle_types'), 'group' => __('nav.services'), 'url' => route('vehicle-types.index')];
        $items[] = ['label' => __('nav.washers'), 'group' => __('nav.services'), 'url' => route('washers.index')];
    }
    if (auth()->user()->can('inventory.view')) {
        $items[] = ['label' => __('nav.inventory'), 'group' => __('nav.inventory'), 'url' => route('inventory-items.index')];
        $items[] = ['label' => __('inventory.purchases'), 'group' => __('nav.inventory'), 'url' => route('inventory-purchases.index')];
        $items[] = ['label' => __('inventory.usages'), 'group' => __('nav.inventory'), 'url' => route('inventory-usages.index')];
        $items[] = ['label' => __('inventory.adjustments'), 'group' => __('nav.inventory'), 'url' => route('inventory-adjustments.index')];
        $items[] = ['label' => __('nav.stock_movements'), 'group' => __('nav.inventory'), 'url' => route('stock-movements.index')];
        $items[] = ['label' => __('nav.suppliers'), 'group' => __('nav.inventory'), 'url' => route('suppliers.index')];
    }
    if (auth()->user()->can('expenses.view')) {
        $items[] = ['label' => __('nav.expenses'), 'group' => __('nav.reports'), 'url' => route('expenses.index')];
        $items[] = ['label' => __('nav.expense_categories'), 'group' => __('nav.reports'), 'url' => route('expense-categories.index')];
    }
    if (auth()->user()->can('reports.view')) {
        $items[] = ['label' => __('nav.reports'), 'group' => __('nav.reports'), 'url' => route('reports.index')];
    }
    if (auth()->user()->can('users.manage')) {
        $items[] = ['label' => __('nav.users'), 'group' => __('nav.reports'), 'url' => route('users.index')];
    }
    if (auth()->user()->can('activity_logs.view')) {
        $items[] = ['label' => __('nav.activity_logs'), 'group' => __('nav.reports'), 'url' => route('activity-logs.index')];
    }
    if (auth()->user()->isOwner()) {
        $items[] = ['label' => __('app.business_settings'), 'group' => 'Pengaturan', 'url' => route('business-settings.edit')];
        $items[] = ['label' => __('app.two_factor_security'), 'group' => 'Pengaturan', 'url' => route('two-factor.settings')];
    }
    $items[] = ['label' => __('app.my_profile'), 'group' => 'Akun', 'url' => route('profile.edit')];
@endphp

<div x-data="{
        open: false,
        query: '',
        activeIndex: 0,
        items: @js($items),
        get filtered() {
            const q = this.query.trim().toLowerCase();
            if (!q) return this.items;
            return this.items.filter(i => i.label.toLowerCase().includes(q) || i.group.toLowerCase().includes(q));
        },
        show() {
            this.open = true;
            this.query = '';
            this.activeIndex = 0;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        move(delta) {
            const len = this.filtered.length;
            if (!len) return;
            this.activeIndex = (this.activeIndex + delta + len) % len;
        },
        go() {
            const item = this.filtered[this.activeIndex];
            if (item) window.location.href = item.url;
        }
     }"
     x-on:keydown.window.ctrl.k.prevent="open ? open = false : show()"
     x-on:keydown.window.meta.k.prevent="open ? open = false : show()"
     x-on:open-command-palette.window="show()"
     x-on:keydown.escape.window="open = false"
     x-show="open"
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto px-4 pt-20 pb-6 flex items-start justify-center print:hidden"
     role="dialog"
     aria-modal="true">

    <div x-show="open"
         x-transition.opacity.duration.150ms
         @click="open = false"
         class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs"></div>

    <div x-show="open"
         x-transition:enter="ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         class="relative w-full max-w-lg bg-surface rounded-2xl border border-slate-200/80 shadow-2xl overflow-hidden">

        <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-100">
            <x-icon name="magnifying-glass" class="w-5 h-5 text-slate-400" />
            <input x-ref="searchInput"
                   x-model="query"
                   @input="activeIndex = 0"
                   @keydown.arrow-down.prevent="move(1)"
                   @keydown.arrow-up.prevent="move(-1)"
                   @keydown.enter.prevent="go()"
                   type="text"
                   placeholder="Cari menu atau halaman..."
                   class="w-full bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
            <kbd class="hidden sm:inline-block px-1.5 py-0.5 text-[10px] font-mono font-semibold text-slate-400 bg-slate-100 rounded border border-slate-200">ESC</kbd>
        </div>

        <ul class="max-h-72 overflow-y-auto scrollbar-thin p-2 space-y-0.5">
            <template x-for="(item, idx) in filtered" :key="item.url">
                <li>
                    <a :href="item.url"
                       @mouseenter="activeIndex = idx"
                       class="flex items-center justify-between px-3 py-2 rounded-lg text-sm transition-colors"
                       :class="idx === activeIndex ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-700 hover:bg-slate-50'">
                        <span x-text="item.label"></span>
                        <span class="text-[11px] text-slate-400" x-text="item.group"></span>
                    </a>
                </li>
            </template>
            <li x-show="filtered.length === 0" class="px-4 py-6 text-center text-xs text-slate-500">
                Menu tidak ditemukan.
            </li>
        </ul>
    </div>
</div>
