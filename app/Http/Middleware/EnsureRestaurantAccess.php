<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the whole /espace-restaurant area.
 *
 * Only an active account holding the "restaurant" role AND attached to a
 * restaurant may enter; everyone else is sent back to the right login page.
 */
class EnsureRestaurantAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('restaurant.login');
        }

        if (!$user->active) {
            Auth::logout();

            return redirect()->route('restaurant.login')
                ->withErrors(['email' => 'Votre session n\'est plus valide. Veuillez vous reconnecter.']);
        }

        if (!$user->isRestaurant() || !$user->restaurant_id) {
            // A platform account (admin/staff) landed here: send it home.
            if ($user->isAdmin() || $user->isStaff()) {
                return redirect()->route('admin.dashboard');
            }

            Auth::logout();

            return redirect()->route('restaurant.login')
                ->withErrors(['email' => 'Ce compte n\'a pas d\'accès à l\'espace restaurant.']);
        }

        if (!$user->restaurant || !$user->restaurant->active) {
            return redirect()->route('restaurant.login')
                ->withErrors(['email' => 'Votre restaurant est désactivé. Contactez la plateforme.']);
        }

        return $next($request);
    }
}
