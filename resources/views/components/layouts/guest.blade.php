<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}"
      data-processing-label="{{ __('crm.common.processing') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%234f46e5'/%3E%3Cpath d='M6 17v-6M12 17V7M18 17v-4' stroke='white' stroke-width='2' stroke-linecap='round'/%3E%3C/svg%3E">
    <title>{{ $title ?? __('crm.auth.login') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-900 p-4">
    <div class="w-full max-w-md">
        <div class="mb-4 flex justify-center">@include('partials.language-switcher')</div>
        <div class="mb-6 text-center">
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-600 text-white">
                <x-icon name="chart" class="h-7 w-7" />
            </div>
            <h1 class="text-2xl font-bold text-white">{{ __('crm.app_name') }}</h1>
            <p class="text-sm text-slate-400">{{ __('crm.app_tagline') }}</p>
        </div>
        <div class="rounded-2xl bg-white p-6 shadow-xl">
            {{ $slot }}
        </div>
    </div>
    @livewireScripts
</body>
</html>
