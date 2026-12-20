@php
    $locale = app()->getLocale();
    $tenant = current_tenant();
    $user = auth()->user();
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}"
      data-processing-label="{{ __('crm.common.processing') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%234f46e5'/%3E%3Cpath d='M6 17v-6M12 17V7M18 17v-4' stroke='white' stroke-width='2' stroke-linecap='round'/%3E%3C/svg%3E">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? __('crm.app_name') }} — {{ $tenant?->name ?? __('crm.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100">
<div x-data="{ mobileOpen: false }" class="flex min-h-screen">

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 z-30 w-64 shrink-0 overflow-y-auto bg-slate-900 lg:static lg:block"
           :class="mobileOpen ? 'block' : 'hidden lg:block'">
        <div class="flex items-center gap-3 px-4 py-4">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white">
                <x-icon name="chart" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
                <p class="truncate text-sm font-bold text-white">{{ $tenant?->name ?? __('crm.app_name') }}</p>
                <p class="text-[11px] text-slate-400">{{ __('crm.app_tagline') }}</p>
            </div>
        </div>

        <nav class="px-2 pb-6">
            @can('dashboard.view')
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">
                    <x-icon name="dashboard" class="h-5 w-5" /> {{ __('crm.nav.dashboard') }}
                </a>
                <a href="{{ route('my-day') }}" class="nav-link {{ request()->routeIs('my-day') ? 'nav-link-active' : '' }}">
                    <x-icon name="check" class="h-5 w-5" /> {{ __('crm.nav.my_day') }}
                </a>
            @endcan

            <p class="nav-group">{{ __('crm.nav.crm') }}</p>
            @can('inbox.view')
                <a href="{{ route('inbox.index') }}" class="nav-link {{ request()->routeIs('inbox.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="phone" class="h-5 w-5" /> {{ __('crm.nav.inbox') }}
                </a>
            @endcan
            @can('leads.view')
                <a href="{{ route('leads.index') }}" class="nav-link {{ request()->routeIs('leads.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="target" class="h-5 w-5" /> {{ __('crm.nav.leads') }}
                </a>
            @endcan
            @can('contacts.view')
                <a href="{{ route('contacts.index') }}" class="nav-link {{ request()->routeIs('contacts.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="user" class="h-5 w-5" /> {{ __('crm.nav.contacts') }}
                </a>
            @endcan
            @can('companies.view')
                <a href="{{ route('companies.index') }}" class="nav-link {{ request()->routeIs('companies.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="building" class="h-5 w-5" /> {{ __('crm.nav.companies') }}
                </a>
            @endcan
            @can('deals.view')
                <a href="{{ route('deals.board') }}" class="nav-link {{ request()->routeIs('deals.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="briefcase" class="h-5 w-5" /> {{ __('crm.nav.deals') }}
                </a>
            @endcan
            @can('activities.view')
                <a href="{{ route('activities.index') }}" class="nav-link {{ request()->routeIs('activities.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="calendar" class="h-5 w-5" /> {{ __('crm.nav.activities') }}
                </a>
            @endcan

            <p class="nav-group">{{ __('crm.nav.sales') }}</p>
            @can('quotes.view')
                <a href="{{ route('quotes.index') }}" class="nav-link {{ request()->routeIs('quotes.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="doc" class="h-5 w-5" /> {{ __('crm.nav.quotes') }}
                </a>
            @endcan
            @can('invoices.view')
                <a href="{{ route('invoices.index') }}" class="nav-link {{ request()->routeIs('invoices.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="invoice" class="h-5 w-5" /> {{ __('crm.nav.invoices') }}
                </a>
            @endcan
            @can('orders.view')
                <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="flag" class="h-5 w-5" /> {{ __('crm.nav.orders') }}
                </a>
            @endcan
            @can('products.view')
                <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.*') ? 'nav-link-active' : '' }}">
                    <x-icon name="box" class="h-5 w-5" /> {{ __('crm.nav.products') }}
                </a>
            @endcan

            @can('settings.view')
                <p class="nav-group">{{ __('crm.nav.config') }}</p>
                <a href="{{ route('settings.company') }}" class="nav-link {{ request()->routeIs('settings.company') ? 'nav-link-active' : '' }}">
                    <x-icon name="cog" class="h-5 w-5" /> {{ __('crm.nav.settings') }}
                </a>
                @can('users.manage')
                    <a href="{{ route('settings.users') }}" class="nav-link {{ request()->routeIs('settings.users') ? 'nav-link-active' : '' }}">
                        <x-icon name="users" class="h-5 w-5" /> {{ __('crm.nav.users') }}
                    </a>
                @endcan
                @can('roles.manage')
                    <a href="{{ route('settings.roles') }}" class="nav-link {{ request()->routeIs('settings.roles') ? 'nav-link-active' : '' }}">
                        <x-icon name="shield" class="h-5 w-5" /> {{ __('crm.nav.roles') }}
                    </a>
                @endcan
                @can('teams.manage')
                    <a href="{{ route('settings.teams') }}" class="nav-link {{ request()->routeIs('settings.teams') ? 'nav-link-active' : '' }}">
                        <x-icon name="team" class="h-5 w-5" /> {{ __('crm.nav.teams') }}
                    </a>
                @endcan
                @can('custom_fields.manage')
                    <a href="{{ route('settings.custom-fields') }}" class="nav-link {{ request()->routeIs('settings.custom-fields') ? 'nav-link-active' : '' }}">
                        <x-icon name="tag" class="h-5 w-5" /> {{ __('crm.nav.custom_fields') }}
                    </a>
                @endcan
                @can('pipelines.manage')
                    <a href="{{ route('settings.pipelines') }}" class="nav-link {{ request()->routeIs('settings.pipelines') ? 'nav-link-active' : '' }}">
                        <x-icon name="pipeline" class="h-5 w-5" /> {{ __('crm.nav.pipelines') }}
                    </a>
                @endcan
                @can('import.execute')
                    <a href="{{ route('settings.import-export') }}" class="nav-link {{ request()->routeIs('settings.import-export') ? 'nav-link-active' : '' }}">
                        <x-icon name="import" class="h-5 w-5" /> {{ __('crm.nav.import_export') }}
                    </a>
                @endcan
                @can('audit.view')
                    <a href="{{ route('settings.audit') }}" class="nav-link {{ request()->routeIs('settings.audit') ? 'nav-link-active' : '' }}">
                        <x-icon name="audit" class="h-5 w-5" /> {{ __('crm.nav.audit') }}
                    </a>
                @endcan
                @can('whatsapp.manage')
                    <a href="{{ route('settings.whatsapp') }}" class="nav-link {{ request()->routeIs('settings.whatsapp') ? 'nav-link-active' : '' }}">
                        <x-icon name="phone" class="h-5 w-5" /> {{ __('crm.nav.whatsapp') }}
                    </a>
                @endcan
            @endcan
        </nav>
    </aside>

    <div x-show="mobileOpen" x-on:click="mobileOpen = false" class="fixed inset-0 z-20 bg-slate-900/40 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3">
            <div class="flex items-center gap-2">
                <button type="button" x-on:click="mobileOpen = ! mobileOpen" class="btn-ghost btn-sm lg:hidden">
                    <x-icon name="pipeline" class="h-5 w-5" />
                </button>
                <div class="text-sm font-semibold text-slate-700">{{ $title ?? '' }}</div>
            </div>

            <div class="flex items-center gap-2">
                @include('partials.language-switcher')
                {{-- Logout stays reachable with JavaScript disabled: it is a plain form post. --}}
                <form method="POST" action="{{ route('logout') }}" class="flex items-center">
                    @csrf
                    <button type="submit" class="btn-ghost btn-sm" title="{{ __('crm.nav.logout') }}">
                        <x-icon name="logout" class="h-4 w-4" />
                        <span class="hidden sm:inline">{{ __('crm.nav.logout') }}</span>
                    </button>
                </form>

                {{-- Account menu: <details> opens without JavaScript. --}}
                <details class="relative">
                    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-slate-700 hover:bg-slate-100 [&::-webkit-details-marker]:hidden">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-indigo-100 text-xs font-bold text-indigo-700">
                            {{ mb_substr($user?->name ?? '?', 0, 1) }}
                        </span>
                        <span class="hidden sm:block">{{ $user?->name }}</span>
                        <x-icon name="chevron-down" class="h-4 w-4" />
                    </summary>
                    <div class="absolute end-0 z-40 mt-2 w-56 rounded-lg border border-slate-200 bg-white p-1 shadow-lg">
                        <div class="px-3 py-2">
                            <p class="text-sm font-semibold text-slate-800">{{ $user?->name }}</p>
                            <p class="text-xs text-slate-500">{{ $user?->email }}</p>
                            <p class="mt-1 text-xs text-indigo-600">{{ $user?->roleName() }}</p>
                        </div>
                        <div class="divider my-1"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-start text-sm text-rose-600 hover:bg-rose-50">
                                <x-icon name="logout" class="h-4 w-4" /> {{ __('crm.nav.logout') }}
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main class="flex-1 p-4 lg:p-6">
            @if (session('status'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

<div x-data="{ show: false, message: '' }"
     x-on:toast.window="message = $event.detail.message; show = true; setTimeout(() => show = false, 3500)"
     x-cloak
     class="fixed bottom-6 start-6 z-50">
    <div x-show="show" x-transition class="rounded-lg bg-slate-900 px-4 py-3 text-sm font-medium text-white shadow-xl">
        <span x-text="message"></span>
    </div>
</div>

@livewireScripts
</body>
</html>
