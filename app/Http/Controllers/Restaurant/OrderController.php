<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AuditLogger;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Orders belonging to this restaurant only — same lifecycle as the
 * platform back-office (F-16 / F-17), narrower visibility.
 */
class OrderController extends Controller
{
    use ManagesOwnRestaurant;

    public function __construct(protected AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $query = Order::with('items')
            ->where('restaurant_id', $this->restaurantId())
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($status !== '' && array_key_exists($status, Order::STATUSES)) {
            $query->where('status', $status);
        }

        return view('restaurant.orders.index', [
            'restaurant' => $this->restaurant(),
            'orders' => $query->paginate(15)->withQueryString(),
            'statuses' => Order::STATUSES,
            'filters' => compact('search', 'status'),
            'counts' => Order::where('restaurant_id', $this->restaurantId())
                ->select('status', \DB::raw('COUNT(*) as c'))
                ->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function newOrders(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'after' => ['required', 'integer', 'min:0'],
        ]);

        $orders = Order::where('restaurant_id', $this->restaurantId())
            ->where('id', '>', $validated['after'])
            ->where('status', 'received')
            ->orderBy('id')
            ->limit(20)
            ->get(['id', 'reference', 'customer_name', 'created_at']);

        return response()->json([
            'orders' => $orders->map(fn (Order $order) => [
                'id' => $order->id,
                'reference' => $order->reference,
                'customer_name' => $order->customer_name,
                'url' => route('restaurant.orders.show', $order),
            ]),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function show(Order $order): View
    {
        $this->denyUnlessOwned($order, 'cette commande');

        return view('restaurant.orders.show', [
            'restaurant' => $this->restaurant(),
            'order' => $order->load(['items', 'deliveryZone', 'statusLogs.user', 'courier']),
            'statuses' => app(OrderWorkflowService::class)->availableStatuses($order, auth()->user()),
        ]);
    }

    public function updateStatus(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $this->denyUnlessOwned($order, 'cette commande');

        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Order::STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'status.in' => 'Statut invalide.',
        ]);

        $previous = $order->status;
        $courier = $workflow->changeStatus($order, $validated['status'], $request->user(), $validated['note'] ?? null);
        $this->audit->log('restaurant_order_status_changed', 'Order', $order->id,
            $order->reference . ' : ' . $previous . ' → ' . $validated['status']);

        $message = 'Statut de la commande ' . $order->reference . ' mis à jour.';
        if ($validated['status'] === 'ready' && !$order->isPickup()) {
            $message = $courier
                ? "Commande prête : {$courier->name} a été affecté à la livraison."
                : 'Commande prête, mais aucun livreur disponible à proximité. L’attribution sera réessayée quand un livreur se connectera.';
        }

        return back()->with('success', $message);
    }
}
