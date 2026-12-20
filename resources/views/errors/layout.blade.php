@php
    // Error pages render outside the localized route group, so the locale is
    // taken from the URL prefix when there is one.
    $segment = request()->segment(1);
    $locale = in_array($segment, ['ar', 'en'], true) ? $segment : (app()->getLocale() === 'en' ? 'en' : 'ar');
    app()->setLocale($locale);

    $code = $code ?? '500';
    $heading = __('crm.errors.'.$code.'_title');
    $message = __('crm.errors.'.$code.'_message');
    if ($heading === 'crm.errors.'.$code.'_title') {
        $heading = __('crm.errors.title');
    }
    if ($message === 'crm.errors.'.$code.'_message') {
        $message = __('crm.errors.generic');
    }
    $tenant = function_exists('current_tenant') ? current_tenant() : null;
    $homeUrl = auth()->check() ? url($locale.'/dashboard') : url($locale.'/login');
    $brand = $tenant?->name ?? __('crm.app_name');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }} — {{ $brand }}</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-100">
    <div class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-2xl font-bold text-indigo-600">
                {{ $code }}
            </div>

            <h1 class="text-xl font-bold text-slate-900">{{ $heading }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ $message }}</p>

            @isset($detail)
                <p class="mt-4 break-words rounded-lg bg-slate-50 px-3 py-2 font-mono text-xs text-slate-500" dir="ltr">{{ $detail }}</p>
            @endisset

            <div class="mt-7 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="{{ $homeUrl }}" class="btn-primary w-full sm:w-auto">
                    <x-icon name="dashboard" class="h-4 w-4" /> {{ __('crm.errors.back_home') }}
                </a>
                <a href="{{ $homeUrl }}"
                   onclick="if (window.history.length > 1) { window.history.back(); return false; }"
                   class="btn-secondary w-full sm:w-auto">
                    <x-icon name="chevron-left" class="h-4 w-4" /> {{ __('crm.errors.go_back') }}
                </a>
            </div>

            <p class="mt-6 text-[11px] text-slate-400">{{ $brand }}</p>
        </div>
    </div>
</body>
</html>
