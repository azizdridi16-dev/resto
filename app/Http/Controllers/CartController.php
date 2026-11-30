<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Models\DeliveryZone;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(protected CartService $cart)
    {
    }

    /**
     * Cart + integrated checkout form (single smooth step).
     */
    public function index(): View
    {
        $pickupEnabled = BusinessSetting::bool('pickup_enabled');
        $deliveryEnabled = BusinessSetting::bool('delivery_enabled');

        return view('cart', [
            'lines' => $this->cart->lines(),
            'subtotal' => $this->cart->subtotal(),
            'invalidLines' => $this->cart->invalidLines(),
            'restaurant' => $this->cart->restaurant(),
            // Checkout form data (F-10 → F-14).
            'zones' => DeliveryZone::where('active', true)->get(),
            'pickupEnabled' => $pickupEnabled,
            'deliveryEnabled' => $deliveryEnabled,
            'defaultMode' => $pickupEnabled ? 'pickup' : 'delivery',
            'slots' => BusinessSetting::availableSlots(),
        ]);
    }

    public function add(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $product = \App\Models\Product::find($validated['product_id']);

        if (!$product || !$product->available) {
            return back()->withErrors([
                'cart' => 'Ce produit n\'est plus disponible.',
            ]);
        }

        // One cart = one restaurant (marketplace rule).
        if ($this->cart->conflictsWith($product)) {
            $current = $this->cart->restaurant();
            $next = $product->restaurant;

            $message = 'Votre panier contient déjà des articles de « ' . ($current?->name ?? 'un autre restaurant')
                . ' ». Un panier ne peut contenir qu\'un seul restaurant : videz-le pour commander chez « '
                . ($next?->name ?? 'ce restaurant') . ' ».';
            $cartUrl = route('cart');

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'cart_url' => $cartUrl,
                ], 422);
            }

            return back()->withErrors(['cart' => $message]);
        }

        $this->cart->add($product->id, (int) ($validated['quantity'] ?? 1));

        // Used by the AJAX add-to-cart on menu cards / chatbot cards.
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'count' => $this->cart->count(),
                'subtotal' => $this->cart->subtotal(),
                'message' => "« {$product->name} » ajouté au panier.",
            ]);
        }

        return back()->with('success', "« {$product->name} » ajouté au panier.");
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $this->cart->update((int) $validated['product_id'], (int) $validated['quantity']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'count' => $this->cart->count(),
                'subtotal' => $this->cart->subtotal(),
            ]);
        }

        return back()->with('success', 'Panier mis à jour.');
    }

    public function remove(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate(['product_id' => ['required', 'integer']]);
        $this->cart->remove((int) $validated['product_id']);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'count' => $this->cart->count(),
                'subtotal' => $this->cart->subtotal(),
            ]);
        }

        return back()->with('success', 'Article retiré du panier.');
    }

    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return redirect()->route('menu')->with('success', 'Votre panier a été vidé.');
    }
}
