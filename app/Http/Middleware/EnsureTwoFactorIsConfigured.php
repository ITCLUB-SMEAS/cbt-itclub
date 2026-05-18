<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorIsConfigured
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('security.admin_two_factor_required')) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user || ! method_exists($user, 'hasEnabledTwoFactorAuthentication')) {
            return $next($request);
        }

        if ($request->routeIs('admin.security.two_factor')) {
            return $next($request);
        }

        if (! $user->hasEnabledTwoFactorAuthentication()) {
            return redirect()->route('admin.security.two_factor');
        }

        return $next($request);
    }
}
