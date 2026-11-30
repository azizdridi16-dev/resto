<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    /**
     * F-15: confirmation page, reachable by unique reference.
     */
    public function show(string $reference): View|abort
    {
        $order = Order::where('reference', $reference)->with(['items', 'deliveryZone'])->firstOrFail();

        return view('order-show', [
            'order' => $order,
            'timeline' => $this->timeline($order),
        ]);
    }

    public function status(string $reference): JsonResponse
    {
        $order = Order::where('reference', strtoupper($reference))->firstOrFail();

        return response()->json([
            'status' => $order->status,
            'label' => $order->statusLabel(),
            'updated_at' => $order->updated_at->toIso8601String(),
            'courier_assigned' => $order->courier_id !== null,
            'timeline' => $this->timeline($order),
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * F-16 / F-17: ordered status steps with completion state.
     *
     * @return array<int, array{key: string, label: string, done: bool, current: bool}>
     */
    protected function timeline(Order $order): array
    {
        $steps = ['received', 'confirmed', 'preparing', 'ready', 'done'];

        if ($order->fulfillment_type === 'delivery') {
            $steps = ['received', 'confirmed', 'preparing', 'ready', 'delivering', 'done'];
        }

        if ($order->status === 'cancelled') {
            return [
                ['key' => 'received', 'label' => Order::STATUSES['received'], 'done' => true, 'current' => false],
                ['key' => 'cancelled', 'label' => Order::STATUSES['cancelled'], 'done' => false, 'current' => true],
            ];
        }

        $currentIndex = array_search($order->status, $steps, true);

        return array_map(function ($step, $index) use ($currentIndex) {
            return [
                'key' => $step,
                'label' => Order::STATUSES[$step],
                'done' => $index < $currentIndex,
                'current' => $index === $currentIndex,
            ];
        }, $steps, array_keys($steps));
    }
}
