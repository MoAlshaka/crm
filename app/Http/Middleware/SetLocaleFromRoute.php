<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleFromRoute
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');
        $supported = array_keys(config('laravellocalization.supportedLocales', ['ar' => [], 'en' => []]));

        abort_unless(in_array($locale, $supported, true), 404);

        // Hand the locale to mcamara so the package owns locale state
        // (session, localized URLs and the language switcher).
        LaravelLocalization::setLocale($locale);
        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);

        return $next($request);
    }
}
