<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();
        $tenant = $user->tenant_id ? Tenant::find($user->tenant_id) : null;

        if (! $tenant) {
            Auth::logout();
            $request->session()->invalidate();

            abort(403, __('crm.auth.no_tenant'));
        }

        app(TenantContext::class)->set($tenant);
        View::share('currentTenant', $tenant);

        return $next($request);
    }
}
