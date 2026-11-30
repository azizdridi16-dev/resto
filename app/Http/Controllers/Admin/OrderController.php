<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AuditLogger;
use App\Services\OrderWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(protected AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $query = Order::with('items')->latest();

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

        return view('admin.orders.index', [
            'orders' => $query->paginate(15)->withQueryString(),
            'statuses' => app(OrderWorkflowService::class)->availableStatuses($order, auth()->user()),
            'filters' => compact('search', 'status'),
            'counts' => Order::select('status', \DB::raw('COUNT(*) as c'))->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items', 'deliveryZone', 'statusLogs.user']),
            'statuses' => Order::STATUSES,
        ]);
    }

    /**
     * F-16 / F-17: status change with an audit/status trail.
     */
    public function updateStatus(Request $request, Order $order, OrderWorkflowService $workflow): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Order::STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'status.in' => 'Statut invalide.',
        ]);

        $previous = $order->status;
        $courier = $workflow->changeStatus($order, $validated['status'], $request->user(), $validated['note'] ?? null);
        $this->audit->log('order_status_changed', 'Order', $order->id,
            $order->reference . ' : ' . $previous . ' → ' . $validated['status']);

        $message = 'Statut de la commande ' . $order->reference . ' mis à jour.';
        if ($validated['status'] === 'ready' && !$order->isPickup()) {
            $message = $courier
                ? "Commande prête : {$courier->name} a été affecté à la livraison."
                : 'Commande prête, aucun livreur disponible à proximité. L’attribution sera réessayée à la connexion d’un livreur.';
        }

        return back()->with('success', $message);
    }
}
