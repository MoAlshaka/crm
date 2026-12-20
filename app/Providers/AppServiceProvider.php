<?php

namespace App\Providers;

use App\Contracts\WhatsApp\WhatsAppProviderContract;
use App\Models\Activity;
use App\Models\Channel;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\WhatsApp\MetaCloudWhatsAppProvider;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class);
        $this->app->bind(WhatsAppProviderContract::class, MetaCloudWhatsAppProvider::class);
    }

    public function boot(): void
    {
        // Default for route() calls made outside a localized request
        // (console commands, tests, notifications).
        \Illuminate\Support\Facades\URL::defaults(['locale' => config('app.locale', 'ar')]);

        Relation::enforceMorphMap([
            'lead' => Lead::class,
            'contact' => Contact::class,
            'company' => Company::class,
            'deal' => Deal::class,
            'activity' => Activity::class,
            'user' => User::class,
            'product' => Product::class,
            'order' => Order::class,
            'channel' => Channel::class,
            'conversation' => Conversation::class,
        ]);

        $this->registerRateLimiters();
        $this->guardWhatsAppConfiguration();
        $this->persistMiddlewareOnLivewireUpdates();
    }

    protected function registerRateLimiters(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('whatsapp-webhook', function (Request $request) {
            return Limit::perMinute(300)->by($request->ip());
        });
    }

    /**
     * Fail loudly at boot: a WhatsApp-enabled install without an app secret
     * would otherwise reject every webhook with a silent 403.
     */
    protected function guardWhatsAppConfiguration(): void
    {
        if (! config('whatsapp.enabled')) {
            return;
        }

        if (blank(config('whatsapp.meta.app_secret'))) {
            throw new RuntimeException(
                'WHATSAPP_ENABLED=true but WHATSAPP_APP_SECRET is empty. '
                .'Set the Meta app secret in .env, or set WHATSAPP_ENABLED=false.'
            );
        }
    }

    /**
     * Livewire's update endpoint runs with the "web" middleware group only, so
     * the tenant, the active-tenant check and the locale resolved for the page
     * are lost on every component interaction (a null current_tenant() used to
     * blow up any screen whose actions touch it, e.g. settings/roles).
     * Livewire re-applies middleware from the original page route only when it
     * is listed as persistent.
     */
    protected function persistMiddlewareOnLivewireUpdates(): void
    {
        \Livewire\Livewire::addPersistentMiddleware([
            \App\Http\Middleware\ResolveTenant::class,
            \App\Http\Middleware\EnsureTenantIsActive::class,
            \App\Http\Middleware\SetLocaleFromRoute::class,
        ]);
    }
}
