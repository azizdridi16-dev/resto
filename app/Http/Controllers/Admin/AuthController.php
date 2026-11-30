<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            if (Auth::user()->isDriver()) {
                return redirect()->route('driver.dashboard');
            }

            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    /**
     * Rate-limited login with generic error messages (§11 — no user enumeration).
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

        $throttleKey = Str::slug($request->ip()) . '|' . strtolower($credentials['email']);

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Trop de tentatives. Réessayez dans {$seconds} secondes.",
            ]);
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            $audit->log('login_failed', 'User', null, 'Échec de connexion pour ' . $credentials['email']);

            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $user = Auth::user();

        if (!$user->active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Ce compte a été désactivé. Contactez l\'administrateur.',
            ]);
        }

        $request->session()->regenerate();

        $audit->log('login_success', 'User', $user->id, $user->email);

        if ($user->isDriver()) {
            return redirect()->route('driver.dashboard');
        }

        if ($user->isRestaurant()) {
            return redirect()->route('restaurant.dashboard');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request, AuditLogger $audit): RedirectResponse
    {
        $audit->log('logout', 'User', auth()->id());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('success', 'Vous êtes déconnecté.');
    }
}
