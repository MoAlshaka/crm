<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Runs on every web request: keeps Livewire's script URL correct when
        // the app lives in a subfolder of the document root.
        $middleware->web(append: [
            \App\Http\Middleware\ConfigureAssetUrls::class,
        ]);

        $middleware->alias([
            'localizationRedirect' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect' => \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            'localeViewPath' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,

            'tenant' => \App\Http\Middleware\ResolveTenant::class,
            'tenant.active' => \App\Http\Middleware\EnsureTenantIsActive::class,
            'admin.auth' => \App\Http\Middleware\EnsureSystemAdmin::class,
            'localize' => \App\Http\Middleware\SetLocaleFromRoute::class,
            'tenant.api' => \App\Http\Middleware\SetTenantFromApiToken::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login', ['locale' => app()->getLocale()]));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
