<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the tenant from the authenticated Sanctum token's user and makes
 * it the active tenant for the rest of the request. Every API query is then
 * scoped by the tenant global scope.
 */
class SetTenantFromApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->tenant_id) {
            abort(403, 'This token is not linked to a company.');
        }

        $tenant = Tenant::query()->find($user->tenant_id);

        if (! $tenant || $tenant->isSuspended()) {
            abort(403, 'Company is not active.');
        }

        app(TenantContext::class)->set($tenant);
        app()->setLocale($tenant->locale ?: 'ar');

        return $next($request);
    }
}
