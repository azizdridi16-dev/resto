<?php

namespace App\Services;

use App\Models\DeliveryZone;
use App\Models\Order;

/**
 * Validates and persists an order atomically (cahier des charges §9.1):
 * transaction + server-side totals + unique reference.
 */
class OrderService
{
    /**
     * @param  array  $customer  name, phone, email, fulfillment_type, address, delivery_zone_id, slot, note
     * @param  array  $cartItems  [product_id => quantity]
     * @return array{order: Order, warnings: string[]}|\Illuminate\Validation\ValidationException
     *
     * @throws \Illuminate\Validation\ValidationException when the cart is no longer orderable
     */
    public function placeOrder(array $customer, array $cartItems): array
    {
        $warnings = [];

        $productIds = array_keys($cartItems);

        $products = \App\Models\Product::whereIn('id', $productIds)->get()->keyBy('id');

        $lines = [];
        $subtotal = 0.0;

        foreach ($cartItems as $productId => $quantity) {
            $product = $products->get((int) $productId);

            if (!$product) {
                $warnings[] = 'Un article de votre panier n\'est plus disponible et a été retiré.';
                continue;
            }

            if (!$product->available) {
                $warnings[] = "« {$product->name} » n'est plus disponible et a été retiré de votre commande.";
                continue;
            }

            $quantity = max(1, min(99, (int) $quantity));
            $lineTotal = round($product->price * $quantity, 2);

            $lines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => $product->price,
                'line_total' => $lineTotal,
            ];

            $subtotal = round($subtotal + $lineTotal, 2);
        }

        if (empty($lines)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'cart' => 'Votre panier ne contient plus d\'article commandable.',
            ]);
        }

        $deliveryFee = 0.0;

        if ($customer['fulfillment_type'] === 'delivery') {
            $zone = DeliveryZone::find($customer['delivery_zone_id'] ?? null);

            if (!$zone || !$zone->active) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'delivery_zone_id' => 'Veuillez choisir une zone de livraison valide.',
                ]);
            }

            $deliveryFee = (float) $zone->fee;

            if ($zone->min_order > 0 && $subtotal < $zone->min_order) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'cart' => 'Le montant minimum pour la livraison dans la zone « ' . $zone->name . ' » est de '
                        . money($zone->min_order) . '.',
                ]);
            }
        }

        $total = round($subtotal + $deliveryFee, 2);

        // Marketplace: the order belongs to the restaurant that sells the
        // dishes (a cart can only ever hold one restaurant's offers).
        $restaurantId = null;
        foreach ($lines as $line) {
            if ($line['product']->restaurant_id !== null) {
                $restaurantId = (int) $line['product']->restaurant_id;
                break;
            }
        }

        // Atomic write: order + items + status log together (§9.1).
        $order = \DB::transaction(function () use ($customer, $lines, $subtotal, $deliveryFee, $total, $restaurantId) {
            $order = Order::create([
                'reference' => Order::generateReference(),
                'restaurant_id' => $restaurantId,
                'customer_name' => $customer['name'],
                'phone' => $customer['phone'],
                'email' => $customer['email'] ?? null,
                'fulfillment_type' => $customer['fulfillment_type'],
                'address' => $customer['address'] ?? null,
                'delivery_zone_id' => $customer['delivery_zone_id'] ?? null,
                'slot' => $customer['slot'] ?? null,
                'note' => $customer['note'] ?? null,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $total,
                'status' => 'received',
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                // Popularity counter used by the chatbot recommender.
                $line['product']->increment('orders_count', $line['quantity']);
            }

            $order->statusLogs()->create([
                'status' => 'received',
                'user_id' => null,
                'note' => 'Commande enregistrée en ligne',
            ]);

            return $order;
        });

        return ['order' => $order, 'warnings' => $warnings];
    }
}
