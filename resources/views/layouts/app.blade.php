<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.app_name')) — {{ __('app.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside class="fixed inset-y-0 left-0 z-30 w-64 bg-slate-900 text-slate-100 transform transition-transform duration-200 lg:translate-x-0 lg:static lg:inset-0 flex flex-col"
               :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'">
            <div class="h-16 flex items-center justify-between px-5 border-b border-slate-800">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-bold text-lg tracking-tight text-white">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-sky-500 text-white text-sm font-extrabold">CO</span>
                    <span>{{ __('app.app_name') }}</span>
                </a>
                <button @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white">&times;</button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    <span>{{ __('nav.dashboard') }}</span>
                </a>

                @can('pos.access')
                    <a href="{{ route('pos.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('pos.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.pos') }}</span>
                    </a>
                @endcan
                @can('transactions.view')
                    <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('transactions.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.transactions') }}</span>
                    </a>
                @endcan
                @can('customers.manage')
                    <a href="{{ route('customers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('customers.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.customers') }}</span>
                    </a>
                @endcan

                @can('services.manage')
                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('nav.services') }}</div>
                    <a href="{{ route('services.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('services.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.services') }}</span>
                    </a>
                    <a href="{{ route('service-prices.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('service-prices.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.service_prices') }}</span>
                    </a>
                    <a href="{{ route('price-requests.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('price-requests.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.price_requests') }}</span>
                    </a>
                    <a href="{{ route('vehicle-types.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('vehicle-types.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.vehicle_types') }}</span>
                    </a>
                    <a href="{{ route('washers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('washers.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.washers') }}</span>
                    </a>
                @endcan

                @can('inventory.view')
                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('nav.inventory') }}</div>
                    <a href="{{ route('inventory-items.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('inventory-items.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.inventory') }}</span>
                    </a>
                    <a href="{{ route('inventory-purchases.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('inventory-purchases.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('inventory.purchases') }}</span>
                    </a>
                    <a href="{{ route('inventory-usages.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('inventory-usages.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('inventory.usages') }}</span>
                    </a>
                    <a href="{{ route('inventory-adjustments.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('inventory-adjustments.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('inventory.adjustments') }}</span>
                    </a>
                    <a href="{{ route('stock-movements.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('stock-movements.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.stock_movements') }}</span>
                    </a>
                    <a href="{{ route('suppliers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('suppliers.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>{{ __('nav.suppliers') }}</span>
                    </a>
                @endcan

                @canany(['expenses.view', 'reports.view', 'users.manage', 'activity_logs.view', 'sheets.manage'])
                    <div class="pt-3 pb-1 px-3 text-xs font-semibold uppercase tracking-wider text-slate-500">{{ __('nav.reports') }}</div>
                    @can('expenses.view')
                        <a href="{{ route('expenses.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('expenses.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <span>{{ __('nav.expenses') }}</span>
                        </a>
                        <a href="{{ route('expense-categories.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('expense-categories.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <span>{{ __('nav.expense_categories') }}</span>
                        </a>
                    @endcan
                    @can('reports.view')
                        <a href="{{ route('reports.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('reports.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <span>{{ __('nav.reports') }}</span>
                        </a>
                    @endcan
                    @can('users.manage')
                        <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('users.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <span>{{ __('nav.users') }}</span>
                        </a>
                    @endcan
                    @can('activity_logs.view')
                        <a href="{{ route('activity-logs.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('activity-logs.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <span>{{ __('nav.activity_logs') }}</span>
                        </a>
                    @endcan
                    @if(auth()->user()->isOwner())
                        <a href="{{ route('two-factor.settings') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('two-factor.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <span>2FA Security</span>
                        </a>
                    @endif
                    @can('sheets.manage')
                        <a href="{{ route('sync-status.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-lg {{ request()->routeIs('sync-status.*') ? 'bg-sky-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <span>{{ __('nav.sync_status') }}</span>
                        </a>
                    @endcan
                @endcanany
            </nav>

            <div class="p-4 border-t border-slate-800 text-xs text-slate-400">
                <div class="font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                <div class="capitalize">{{ __('app.roles.' . (auth()->user()->getRoleNames()->first() ?? 'cashier')) }}</div>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 print:hidden">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600">
                        &#9776;
                    </button>
                    <h1 class="text-lg font-semibold text-slate-800">@yield('title', __('app.dashboard'))</h1>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Language Switcher -->
                    <form action="{{ route('locale.update') }}" method="POST" class="flex items-center gap-1">
                        @csrf
                        <select name="locale" onchange="this.form.submit()" aria-label="{{ __('app.language') }}"
                                class="text-xs rounded-lg border-slate-300 bg-slate-50 px-2.5 py-1.5 font-medium text-slate-700 focus:ring-sky-500 focus:border-sky-500">
                            <option value="id" @selected(app()->getLocale() === 'id')>ID — {{ __('app.indonesian') }}</option>
                            <option value="en" @selected(app()->getLocale() === 'en')>EN — {{ __('app.english') }}</option>
                        </select>
                    </form>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-700 px-3 py-1.5 rounded-lg border border-rose-200 hover:bg-rose-50">
                            {{ __('app.logout') }}
                        </button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @if(session('success'))
                    <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
