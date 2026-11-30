<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(protected AuditLogger $audit)
    {
    }

    public function edit(): \Illuminate\View\View
    {
        $keys = array_keys(BusinessSetting::defaults());

        $settings = [];
        foreach ($keys as $key) {
            $settings[$key] = BusinessSetting::get($key);
        }

        return view('admin.settings', [
            'settings' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'restaurant_name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'opening_hours' => ['nullable', 'string', 'max:1000'],
            'opening_json' => ['nullable', 'string'],
            'pickup_enabled' => ['nullable', 'in:0,1'],
            'delivery_enabled' => ['nullable', 'in:0,1'],
            'delivery_radius' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'footer_note' => ['nullable', 'string', 'max:255'],
            'chatbot_enabled' => ['nullable', 'in:0,1'],
            'chatbot_welcome' => ['nullable', 'string', 'max:1000'],
            'social_instagram' => ['nullable', 'url', 'max:255'],
            'social_facebook' => ['nullable', 'url', 'max:255'],
        ], [
            'restaurant_name.required' => 'Le nom du restaurant est requis.',
            'email.email' => 'Adresse e-mail invalide.',
            'social_instagram.url' => 'URL Instagram invalide.',
            'social_facebook.url' => 'URL Facebook invalide.',
        ]);

        // Validate the weekly opening-hours JSON before storing it.
        if (!empty($validated['opening_json'])) {
            $decoded = json_decode($validated['opening_json'], true);
            if (!is_array($decoded)) {
                return back()->withErrors(['opening_json' => 'Format des horaires invalide.'])->withInput();
            }
        }

        foreach ($validated as $key => $value) {
            BusinessSetting::set($key, $value);
        }

        // Booleans stored as 0/1: ensure explicit values when unchecked.
        BusinessSetting::set('pickup_enabled', $request->input('pickup_enabled', '0'));
        BusinessSetting::set('delivery_enabled', $request->input('delivery_enabled', '0'));
        BusinessSetting::set('chatbot_enabled', $request->input('chatbot_enabled', '0'));

        BusinessSetting::forgetCache();

        $this->audit->log('settings_updated', 'BusinessSetting', null, implode(', ', array_keys($validated)));

        return back()->with('success', 'Paramètres enregistrés.');
    }

    /**
     * Delivery zones CRUD (simple inline management).
     */
    public function storeZone(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'fee' => ['required', 'numeric', 'min:0', 'max:999'],
            'min_order' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ]);

        \App\Models\DeliveryZone::create($validated + ['active' => true]);

        $this->audit->log('zone_created', 'DeliveryZone', null, $validated['name']);

        return back()->with('success', 'Zone de livraison créée.');
    }

    public function updateZone(Request $request, \App\Models\DeliveryZone $zone): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'fee' => ['required', 'numeric', 'min:0', 'max:999'],
            'min_order' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ]);

        $zone->update($validated);

        $this->audit->log('zone_updated', 'DeliveryZone', $zone->id, $zone->name);

        return back()->with('success', 'Zone mise à jour.');
    }

    public function toggleZone(\App\Models\DeliveryZone $zone): RedirectResponse
    {
        $zone->update(['active' => !$zone->active]);

        $this->audit->log('zone_toggled', 'DeliveryZone', $zone->id, $zone->name);

        return back()->with('success', 'Visibilité de la zone mise à jour.');
    }

    public function destroyZone(\App\Models\DeliveryZone $zone): RedirectResponse
    {
        $zone->delete();

        $this->audit->log('zone_deleted', 'DeliveryZone', $zone->id, $zone->name);

        return back()->with('success', 'Zone supprimée.');
    }
}
