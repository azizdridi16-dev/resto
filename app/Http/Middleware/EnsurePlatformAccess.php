<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps partner accounts out of the platform back-office (/admin).
 *
 * Restaurant managers only ever see their own data through
 * /espace-restaurant — this middleware is the hard boundary.
 */
class EnsurePlatformAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isRestaurant()) {
            return redirect()->route('restaurant.dashboard');
        }

        if ($user && $user->isDriver()) {
            return redirect()->route('driver.dashboard');
        }

        return $next($request);
    }
}
