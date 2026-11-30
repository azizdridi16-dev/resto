<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires an authenticated account whose "active" flag is true.
 * Complements Laravel's "auth" middleware for disabled accounts.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->active) {
            auth()->logout();

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Votre session n\'est plus valide. Veuillez vous reconnecter.']);
        }

        return $next($request);
    }
}
