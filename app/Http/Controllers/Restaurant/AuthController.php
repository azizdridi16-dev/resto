<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Login / logout for partner restaurants ("Espace restaurant").
 * This page is separate from the platform admin on purpose: a restaurant
 * manager never sees another restaurant's data.
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();

            if ($user->isRestaurant() && $user->restaurant_id) {
                return redirect()->route('restaurant.dashboard');
            }

            if ($user->isAdmin() || $user->isStaff()) {
                return redirect()->route('admin.dashboard');
            }
        }

        return view('restaurant.login');
    }

    /**
     * Rate-limited, generic messages (§11 — no user enumeration).
     */
    public function login(Request $request, AuditLogger $audit): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Adresse e-mail requise.',
            'password.required' => 'Mot de passe requis.',
        ]);

        $throttleKey = 'resto|' . Str::slug($request->ip()) . '|' . strtolower($credentials['email']);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Trop de tentatives. Réessayez dans {$seconds} secondes.",
            ]);
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            $audit->log('restaurant_login_failed', 'User', null, 'Échec de connexion espace restaurant : ' . $credentials['email']);

            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent à aucun compte restaurant.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $user = Auth::user();

        // Platform accounts (admin/staff) must use /admin/connexion instead.
        if (!$user->active || !$user->isRestaurant() || !$user->restaurant_id) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Ces identifiants ne correspondent à aucun compte restaurant.',
            ]);
        }

        $request->session()->regenerate();

        $audit->log('restaurant_login_success', 'User', $user->id, $user->email);

        return redirect()->intended(route('restaurant.dashboard'));
    }

    public function logout(Request $request, AuditLogger $audit): RedirectResponse
    {
        $audit->log('restaurant_logout', 'User', auth()->id());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('restaurant.login')->with('success', 'Vous êtes déconnecté.');
    }
}
