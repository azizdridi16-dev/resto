<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureDriverAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('driver.login');
        }

        if (!$user->active) {
            Auth::logout();

            return redirect()->route('driver.login')
                ->withErrors(['email' => 'Ce compte n’a pas accès à l’espace livreur.']);
        }

        if (!$user->isDriver()) {
            if ($user->isRestaurant()) {
                return redirect()->route('restaurant.dashboard');
            }

            return redirect()->route('admin.dashboard');
        }

        return $next($request);
    }
}
