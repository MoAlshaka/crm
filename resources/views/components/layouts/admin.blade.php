@php($admin = auth('admin')->user())
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
      data-processing-label="{{ __('crm.common.processing') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%234f46e5'/%3E%3Cpath d='M6 17v-6M12 17V7M18 17v-4' stroke='white' stroke-width='2' stroke-linecap='round'/%3E%3C/svg%3E">
    <title>{{ $title ?? __('crm.admin.title') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100">
<div class="flex min-h-screen">
    <aside class="w-64 shrink-0 bg-slate-900 p-2">
        <div class="flex items-center gap-3 px-3 py-4">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-600 text-white">
                <x-icon name="shield" class="h-5 w-5" />
            </div>
            <div>
                <p class="text-sm font-bold text-white">{{ __('crm.admin.title') }}</p>
                <p class="text-[11px] text-slate-400">{{ __('crm.app_name') }}</p>
            </div>
        </div>
        <nav class="space-y-1">
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'nav-link-active' : '' }}">
                <x-icon name="chart" class="h-5 w-5" /> {{ __('crm.admin.stats') }}
            </a>
            <a href="{{ route('admin.companies') }}" class="nav-link {{ request()->routeIs('admin.companies') ? 'nav-link-active' : '' }}">
                <x-icon name="building" class="h-5 w-5" /> {{ __('crm.admin.companies') }}
            </a>
            <a href="{{ route('admin.plans') }}" class="nav-link {{ request()->routeIs('admin.plans') ? 'nav-link-active' : '' }}">
                <x-icon name="star" class="h-5 w-5" /> {{ __('crm.admin.plans') }}
            </a>
        </nav>
        <div class="mt-6 border-t border-slate-800 pt-3">
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="nav-link w-full text-rose-300 hover:text-white">
                    <x-icon name="logout" class="h-5 w-5" /> {{ __('crm.nav.logout') }}
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3">
            <span class="text-sm font-semibold text-slate-700">{{ $title ?? __('crm.admin.title') }}</span>
            <div class="flex items-center gap-3">
                @include('partials.language-switcher')
                <span class="text-sm text-slate-600">{{ $admin?->name }}</span>
            </div>
        </header>
        <main class="flex-1 p-4 lg:p-6">
            @if (session('status'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
@livewireScripts
</body>
</html>
