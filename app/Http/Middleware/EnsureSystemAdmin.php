<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSystemAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('admin')->check()) {
            return redirect()->guest(route('admin.login', ['locale' => app()->getLocale()]));
        }

        if (! Auth::guard('admin')->user()->is_active) {
            Auth::guard('admin')->logout();

            return redirect()->route('admin.login', ['locale' => app()->getLocale()])->withErrors([
                'email' => __('crm.admin.inactive_admin'),
            ]);
        }

        return $next($request);
    }
}
