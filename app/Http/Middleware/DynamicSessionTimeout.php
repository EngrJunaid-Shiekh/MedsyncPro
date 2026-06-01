<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Setting;
use Illuminate\Support\Facades\Config;

class DynamicSessionTimeout
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $timeout = Setting::get('session_timeout', config('session.lifetime'));
        
        // Ensure it's a valid integer and set it for the current lifecycle
        if (is_numeric($timeout) && $timeout > 0) {
            Config::set('session.lifetime', (int) $timeout);
        }

        return $next($request);
    }
}
