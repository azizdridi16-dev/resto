<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected OrderService $orders,
    ) {
    }

    /**
     * F-10 → F-15: validate, recalculate server-side, persist atomically.
     */
    public function store(Request $request): RedirectResponse
    {
        $pickupEnabled = BusinessSetting::bool('pickup_enabled');
        $deliveryEnabled = BusinessSetting::bool('delivery_enabled');

        $modes = array_filter(['pickup' => $pickupEnabled, 'delivery' => $deliveryEnabled]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9 ().-]{6,30}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'fulfillment_type' => ['required', 'in:' . implode(',', array_keys($modes))],
            'address' => ['required_if:fulfillment_type,delivery', 'nullable', 'string', 'max:255'],
            'delivery_zone_id' => ['required_if:fulfillment_type,delivery', 'nullable', 'integer', 'exists:delivery_zones,id'],
            'slot' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:1000'],
            'accept' => ['accepted'],
        ], [
            'name.required' => 'Votre nom est requis.',
            'phone.required' => 'Votre téléphone est requis.',
            'phone.regex' => 'Le numéro de téléphone contient des caractères non autorisés.',
            'email.email' => 'L\'adresse e-mail saisie n\'est pas valide.',
            'fulfillment_type.required' => 'Veuillez choisir un mode de réception.',
            'fulfillment_type.in' => 'Ce mode de réception n\'est pas disponible actuellement.',
            'address.required_if' => 'L\'adresse de livraison est obligatoire.',
            'delivery_zone_id.required_if' => 'Veuillez choisir votre zone de livraison.',
            'delivery_zone_id.exists' => 'Cette zone de livraison n\'existe pas.',
            'accept.accepted' => 'Veuillez accepter de fournir vos coordonnées pour traiter la commande.',
        ]);

        // T-06: block unavailable products with an explicit message.
        $invalid = $this->cart->invalidLines();
        if ($invalid->isNotEmpty() && $this->cart->lines()->where('valid', true)->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Aucun article de votre panier n\'est disponible actuellement.',
            ]);
        }

        // Server-side recalculation (T-05): prices come from the DB only.
        $result = $this->orders->placeOrder($validated, session('cart', []));

        $order = $result['order'];

        // Cart is cleared only after a successful write.
        $this->cart->clear();

        return redirect()
            ->route('order.show', $order->reference)
            ->with('order_submitted', true)
            ->with('success', 'Votre commande ' . $order->reference . ' a bien été transmise au restaurant !')
            ->with('warnings', $result['warnings']);
    }
}
