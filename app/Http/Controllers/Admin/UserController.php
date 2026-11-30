<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Internal accounts — ADMIN ONLY (enforced in routes + canManage()).
 */
class UserController extends Controller
{
    public function __construct(protected AuditLogger $audit)
    {
    }

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::whereIn('role', ['admin', 'staff', 'driver'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'role' => ['required', 'in:admin,staff,driver'],
        ], [
            'email.unique' => 'Un compte existe déjà avec cet e-mail.',
            'password.min' => 'Le mot de passe doit faire au moins 8 caractères avec des lettres et des chiffres.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => $validated['role'],
            'active' => true,
        ]);

        $this->audit->log('user_created', 'User', null, $validated['email'] . ' (' . $validated['role'] . ')');

        return back()->with('success', 'Compte créé.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:admin,staff,driver'],
            'active' => ['nullable', 'in:0,1'],
        ]);

        // Never allow disabling/demoting your own account.
        if ($user->id === auth()->id()) {
            $validated['role'] = $user->role;
            $validated['active'] = '1';
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'active' => $validated['active'] === '1',
        ]);

        $this->audit->log('user_updated', 'User', $user->id, $user->email);

        return back()->with('success', 'Compte mis à jour.');
    }

    /**
     * Secure password reset (admin action, never shows the new password).
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        $user->update(['password' => $validated['password']]);

        $this->audit->log('user_password_reset', 'User', $user->id, $user->email);

        return back()->with('success', 'Mot de passe réinitialisé pour ' . $user->email . '.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte.');
        }

        $email = $user->email;
        $user->delete();

        $this->audit->log('user_deleted', 'User', null, $email);

        return back()->with('success', 'Compte supprimé.');
    }
}
