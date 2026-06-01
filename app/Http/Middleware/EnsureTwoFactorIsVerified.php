<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;
use App\Models\Setting;

class EnsureTwoFactorIsVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // If not logged in or doesn't have the Admin role, skip check
        if (!$user || !$user->hasRole('Admin')) {
            return $next($request);
        }

        // If 2FA is disabled globally, skip check
        if (Setting::get('enable_2fa') !== '1') {
            return $next($request);
        }

        // If verified in session, allow request
        if ($request->session()->has('two_factor_verified')) {
            return $next($request);
        }

        // Allow access to 2FA routes to prevent redirect loops
        if ($request->is('verify-2fa*') || $request->is('logout')) {
            return $next($request);
        }

        // Redirect to 2FA verification page
        return redirect()->route('verify-2fa.index');
    }
}
