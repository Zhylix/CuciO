@php
    $businessSetting = \App\Models\BusinessSetting::current();
    $businessName = filled($businessSetting->business_name) ? $businessSetting->business_name : __('app.app_name');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
    <meta name="theme-color" content="#0284c7">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $businessName) — {{ $businessName }}</title>
    @if($businessSetting->logo_url)
        <link rel="icon" href="{{ $businessSetting->logo_url }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media (max-width: 1023.98px) {
            [data-sidebar-drawer] {
                position: fixed;
                inset-block: 0;
                left: 0;
                translate: -100% 0;
            }
            [data-sidebar-drawer][data-sidebar-open="true"] {
                translate: 0 0;
            }
        }
    </style>
</head>
<body class="bg-surface-muted text-slate-900 antialiased" x-data="{ sidebarOpen: false, sidebarReady: false }" x-init="$nextTick(() => sidebarReady = true)" @keydown.escape.window="sidebarOpen = false">
    <div class="min-h-dvh flex">
        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen"
             x-cloak
             x-transition.opacity.duration.200ms
             @click="sidebarOpen = false"
             class="fixed inset-0 z-20 bg-slate-900/50 backdrop-blur-xs lg:hidden print:hidden"
             aria-hidden="true"></div>

        <!-- Sidebar -->
        <aside data-sidebar-drawer
               :data-sidebar-open="sidebarOpen ? 'true' : 'false'"
               class="fixed inset-y-0 left-0 z-30 w-64 bg-slate-900 text-slate-100 -translate-x-full transform lg:translate-x-0 lg:static lg:inset-0 flex flex-col print:hidden"
               :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarReady ? 'transition-transform duration-200 lg:transition-none' : '']">
            <div class="h-16 flex items-center justify-between gap-2 px-5 border-b border-slate-800/80">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 min-w-0 font-bold text-lg tracking-tight text-white">
                    @if($businessSetting->logo_url)
                        <img src="{{ $businessSetting->logo_url }}" alt="{{ $businessName }}" class="h-8 w-8 rounded-lg object-contain bg-white/10 shrink-0">
                    @else
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-brand-700 text-white text-sm font-extrabold shadow-xs">CO</span>
                    @endif
                    <span class="truncate">{{ $businessName }}</span>
                </a>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg text-slate-400 hover:text-white active:bg-slate-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 transition cursor-pointer" aria-label="Close sidebar">
                    <x-icon name="x-mark" class="w-5 h-5" />
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto scrollbar-thin px-3 py-4 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                    <x-icon name="home" />
                    <span>{{ __('nav.dashboard') }}</span>
                </a>

                @can('pos.access')
                    <a href="{{ route('pos.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('pos.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="cash-register" />
                        <span>{{ __('nav.pos') }}</span>
                    </a>
                @endcan
                @can('transactions.view')
                    <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('transactions.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="receipt" />
                        <span>{{ __('nav.transactions') }}</span>
                    </a>
                @endcan
                @can('customers.manage')
                    <a href="{{ route('customers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('customers.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="users" />
                        <span>{{ __('nav.customers') }}</span>
                    </a>
                @endcan

                @can('services.manage')
                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('nav.services') }}</div>
                    <a href="{{ route('services.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('services.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="sparkles" />
                        <span>{{ __('nav.services') }}</span>
                    </a>
                    <a href="{{ route('service-prices.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('service-prices.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="tag" />
                        <span>{{ __('nav.service_prices') }}</span>
                    </a>
                    <a href="{{ route('price-requests.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('price-requests.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="check-badge" />
                        <span>{{ __('nav.price_requests') }}</span>
                    </a>
                    <a href="{{ route('vehicle-types.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('vehicle-types.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="truck" />
                        <span>{{ __('nav.vehicle_types') }}</span>
                    </a>
                    <a href="{{ route('washers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('washers.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="user-group" />
                        <span>{{ __('nav.washers') }}</span>
                    </a>
                @endcan

                @can('inventory.view')
                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('nav.inventory') }}</div>
                    <a href="{{ route('inventory-items.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('inventory-items.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="cube" />
                        <span>{{ __('nav.inventory') }}</span>
                    </a>
                    <a href="{{ route('inventory-purchases.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('inventory-purchases.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="arrow-down-tray" />
                        <span>{{ __('inventory.purchases') }}</span>
                    </a>
                    <a href="{{ route('inventory-usages.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('inventory-usages.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="arrow-up-tray" />
                        <span>{{ __('inventory.usages') }}</span>
                    </a>
                    <a href="{{ route('inventory-adjustments.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('inventory-adjustments.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="adjustments" />
                        <span>{{ __('inventory.adjustments') }}</span>
                    </a>
                    <a href="{{ route('stock-movements.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('stock-movements.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="arrows-right-left" />
                        <span>{{ __('nav.stock_movements') }}</span>
                    </a>
                    <a href="{{ route('suppliers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('suppliers.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <x-icon name="building-storefront" />
                        <span>{{ __('nav.suppliers') }}</span>
                    </a>
                @endcan

                @canany(['expenses.view', 'reports.view', 'users.manage', 'activity_logs.view', 'sheets.manage'])
                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('nav.reports') }}</div>
                    @can('expenses.view')
                        <a href="{{ route('expenses.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('expenses.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="banknotes" />
                            <span>{{ __('nav.expenses') }}</span>
                        </a>
                        <a href="{{ route('expense-categories.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('expense-categories.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="folder" />
                            <span>{{ __('nav.expense_categories') }}</span>
                        </a>
                    @endcan
                    @can('reports.view')
                        <a href="{{ route('sales.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('sales.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="banknotes" />
                            <span>{{ __('nav.sales') }}</span>
                        </a>
                    @endcan
                    @can('reports.view')
                        <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="chart-bar" />
                            <span>{{ __('nav.reports') }}</span>
                        </a>
                    @endcan
                    @can('users.manage')
                        <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('users.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="users" />
                            <span>{{ __('nav.users') }}</span>
                        </a>
                    @endcan
                    @can('activity_logs.view')
                        <a href="{{ route('activity-logs.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('activity-logs.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="clipboard-document-list" />
                            <span>{{ __('nav.activity_logs') }}</span>
                        </a>
                    @endcan
                    @if(auth()->user()->isOwner())
                        <a href="{{ route('business-settings.edit') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('business-settings.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="cog" />
                            <span>{{ __('app.business_settings') }}</span>
                        </a>
                        <a href="{{ route('two-factor.settings') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('two-factor.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="shield-check" />
                            <span>{{ __('app.two_factor_security') }}</span>
                        </a>
                    @endif
                    @can('sheets.manage')
                        <a href="{{ route('sync-status.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('sync-status.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                            <x-icon name="arrow-path" />
                            <span>{{ __('nav.sync_status') }}</span>
                        </a>
                    @endcan
                @endcanany
            </nav>

            <div class="p-4 border-t border-slate-800 text-xs text-slate-300 space-y-2">
                <div>
                    <div class="font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                    <div class="capitalize">{{ __('app.roles.' . (auth()->user()->getRoleNames()->first() ?? 'cashier')) }}</div>
                </div>
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center justify-center gap-2 px-2.5 py-1.5 rounded-lg font-medium {{ request()->routeIs('profile.*') ? 'bg-brand-500/15 text-brand-300 ring-1 ring-inset ring-brand-500/25 font-semibold' : 'bg-slate-800 text-slate-200 hover:bg-slate-700' }}">
                    <x-icon name="user-circle" class="w-4 h-4 shrink-0" />
                    <span>{{ __('app.my_profile') }}</span>
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="sticky top-0 z-20 min-h-16 bg-white/95 backdrop-blur-md border-b border-slate-200/80 px-2.5 sm:px-6 flex items-center justify-between gap-1.5 sm:gap-4 print:hidden">
                <div class="flex-1 flex items-center gap-1.5 sm:gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = !sidebarOpen" class="lg:hidden min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 active:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 transition cursor-pointer shrink-0" aria-label="Toggle sidebar">
                        <x-icon name="bars-3" class="w-5 h-5" />
                    </button>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight truncate">@yield('title', __('app.dashboard'))</h1>
                </div>

                <div class="flex items-center gap-1 sm:gap-2.5 shrink-0">
                    <button type="button"
                            @click="$dispatch('open-command-palette')"
                            class="hidden md:inline-flex items-center gap-2 min-h-[44px] lg:min-h-0 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-slate-50/80 hover:bg-slate-100 text-xs text-slate-600 transition cursor-pointer">
                        <x-icon name="magnifying-glass" class="w-3.5 h-3.5 text-slate-500" />
                        <span>{{ __('app.search_placeholder') }}</span>
                        <kbd class="px-1.5 py-0.5 text-[10px] font-mono font-semibold text-slate-600 bg-white rounded border border-slate-200">Ctrl+K</kbd>
                    </button>

                    @can('pos.access')
                        @if(!request()->routeIs('pos.*'))
                            <x-button :href="route('pos.index')" variant="primary" size="sm"
                                      class="min-w-[44px] sm:min-w-0 px-2.5 sm:px-3.5"
                                      :aria-label="__('nav.pos')"
                                      :title="__('nav.pos')">
                                <x-icon name="plus" class="w-4 h-4 shrink-0" />
                                <span class="hidden sm:inline">{{ __('nav.pos') }}</span>
                            </x-button>
                        @endif
                    @endcan

                    <!-- Language Switcher -->
                    <form action="{{ route('locale.update') }}" method="POST" class="flex items-center">
                        @csrf
                        <select name="locale" onchange="this.form.submit()" aria-label="{{ __('app.language') }}"
                                class="min-h-[44px] lg:min-h-0 text-sm sm:text-xs rounded-lg border border-slate-200 bg-slate-50 px-1.5 sm:px-2.5 py-1.5 font-medium text-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 cursor-pointer max-w-[68px] sm:max-w-none">
                            <option value="id" @selected(app()->getLocale() === 'id')>ID</option>
                            <option value="en" @selected(app()->getLocale() === 'en')>EN</option>
                        </select>
                    </form>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="min-h-[44px] min-w-[44px] lg:min-h-0 lg:min-w-0 inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-rose-600 hover:text-rose-700 active:bg-rose-100 px-2 sm:px-3 py-1.5 rounded-lg border border-rose-200 hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 transition cursor-pointer" aria-label="{{ __('app.logout') }}">
                            <x-icon name="arrow-right-on-rectangle" class="w-4 h-4" />
                            <span class="hidden sm:inline">{{ __('app.logout') }}</span>
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex-1 px-4 pt-4 sm:px-6 sm:pt-6 safe-pb-nav">
                <x-toast />
                <x-confirm-dialog />
                <x-command-palette />

                @if($errors->any())
                    <x-alert variant="danger" dismissible class="mb-4">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                @yield('content')
            </main>

            <!-- Mobile Bottom Navigation (thumb-zone quick actions) -->
            <nav aria-label="Mobile navigation" class="lg:hidden fixed bottom-0 inset-x-0 z-20 bg-white/95 backdrop-blur-md border-t border-slate-200 safe-bottom-bar print:hidden">
                <div class="grid grid-flow-col auto-cols-fr">
                    <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif class="min-h-[56px] flex flex-col items-center justify-center gap-1 px-1 text-[11px] font-medium active:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500 {{ request()->routeIs('dashboard') ? 'text-brand-700 font-semibold' : 'text-slate-600' }}">
                        <x-icon name="home" class="w-5 h-5" />
                        <span class="truncate max-w-full">{{ __('nav.dashboard') }}</span>
                    </a>
                    @can('pos.access')
                        <a href="{{ route('pos.index') }}" @if(request()->routeIs('pos.*')) aria-current="page" @endif class="min-h-[56px] flex flex-col items-center justify-center gap-1 px-1 text-[11px] font-medium active:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500 {{ request()->routeIs('pos.*') ? 'text-brand-700 font-semibold' : 'text-slate-600' }}">
                            <x-icon name="cash-register" class="w-5 h-5" />
                            <span class="truncate max-w-full">{{ __('nav.pos') }}</span>
                        </a>
                    @endcan
                    @can('transactions.view')
                        <a href="{{ route('transactions.index') }}" @if(request()->routeIs('transactions.*')) aria-current="page" @endif class="min-h-[56px] flex flex-col items-center justify-center gap-1 px-1 text-[11px] font-medium active:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500 {{ request()->routeIs('transactions.*') ? 'text-brand-700 font-semibold' : 'text-slate-600' }}">
                            <x-icon name="receipt" class="w-5 h-5" />
                            <span class="truncate max-w-full">{{ __('nav.transactions') }}</span>
                        </a>
                    @endcan
                    @can('reports.view')
                        <a href="{{ route('reports.index') }}" @if(request()->routeIs('reports.*')) aria-current="page" @endif class="min-h-[56px] flex flex-col items-center justify-center gap-1 px-1 text-[11px] font-medium active:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-brand-500 {{ request()->routeIs('reports.*') ? 'text-brand-700 font-semibold' : 'text-slate-600' }}">
                            <x-icon name="chart-bar" class="w-5 h-5" />
                            <span class="truncate max-w-full">{{ __('nav.reports') }}</span>
                        </a>
                    @endcan
                </div>
            </nav>
        </div>
    </div>
    <script>
        (function () {
            function resetSubmitButtons() {
                document.querySelectorAll('button[data-guarded-submit="1"]').forEach((btn) => {
                    btn.disabled = false;
                    btn.classList.remove('opacity-70', 'cursor-wait');
                    btn.removeAttribute('aria-busy');
                    btn.removeAttribute('data-guarded-submit');
                });
            }

            window.addEventListener('pageshow', resetSubmitButtons);

            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (!form || (form.method || '').toLowerCase() === 'get') return;
                if (form.hasAttribute('data-no-guard') || form.hasAttribute('data-ajax')) return;
                if (form.dataset?.confirm && !form.dataset?.confirmed) return;

                const btn = e.submitter || form.querySelector('button[type="submit"]:not([disabled])');
                if (!btn) return;

                setTimeout(() => {
                    if (e.defaultPrevented) return;
                    btn.disabled = true;
                    btn.setAttribute('data-guarded-submit', '1');
                    btn.classList.add('opacity-70', 'cursor-wait');
                    btn.setAttribute('aria-busy', 'true');

                    setTimeout(() => {
                        if (btn.isConnected && btn.getAttribute('data-guarded-submit') === '1') {
                            btn.disabled = false;
                            btn.classList.remove('opacity-70', 'cursor-wait');
                            btn.removeAttribute('aria-busy');
                            btn.removeAttribute('data-guarded-submit');
                        }
                    }, 8000);
                }, 0);
            });
        })();
    </script>
</body>
</html>
