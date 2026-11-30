<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Models\ContactMessage;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('contact');
    }

    /**
     * F-05: validated contact form. On success the message is stored and
     * visible in the administration (no promise of external e-mail sending).
     */
    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'subject' => ['required', 'string', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'name.required' => 'Merci d\'indiquer votre nom.',
            'email.required' => 'Merci d\'indiquer votre e-mail.',
            'email.email' => 'L\'adresse e-mail saisie n\'est pas valide.',
            'subject.required' => 'Merci d\'indiquer un sujet.',
            'message.required' => 'Merci d\'écrire votre message.',
            'message.min' => 'Votre message doit contenir au moins 10 caractères.',
        ]);

        ContactMessage::create($validated);

        $audit->log('contact_message_received', 'ContactMessage', null, 'Nouveau message de ' . $validated['name']);

        return back()->with('success', 'Merci ! Votre message a bien été envoyé, nous vous répondrons rapidement.');
    }
}
