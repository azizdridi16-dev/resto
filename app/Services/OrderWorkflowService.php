<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderWorkflowService
{
    public function __construct(private DeliveryDispatchService $dispatch)
    {
    }

    public function availableStatuses(Order $order, User $actor): array
    {
        if ($actor->isDriver()) {
            if ($order->courier_id !== $actor->id) {
                return [];
            }

            return match ($order->status) {
                'ready' => ['delivering' => Order::STATUSES['delivering']],
                'delivering' => ['done' => Order::STATUSES['done']],
                default => [],
            };
        }

        return match ($order->status) {
            'received' => ['confirmed' => Order::STATUSES['confirmed'], 'cancelled' => Order::STATUSES['cancelled']],
            'confirmed' => ['preparing' => Order::STATUSES['preparing'], 'cancelled' => Order::STATUSES['cancelled']],
            'preparing' => ['ready' => Order::STATUSES['ready'], 'cancelled' => Order::STATUSES['cancelled']],
            'ready' => $order->isPickup() ? ['done' => Order::STATUSES['done']] : [],
            default => [],
        };
    }

    public function changeStatus(Order $order, string $nextStatus, User $actor, ?string $note = null): ?User
    {
        $allowed = $this->availableStatuses($order, $actor);

        if (!array_key_exists($nextStatus, $allowed)) {
            throw ValidationException::withMessages([
                'status' => 'Cette étape ne peut pas être effectuée maintenant.',
            ]);
        }

        DB::transaction(function () use ($order, $nextStatus, $actor, $note): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $allowed = $this->availableStatuses($lockedOrder, $actor);

            if (!array_key_exists($nextStatus, $allowed)) {
                throw ValidationException::withMessages([
                    'status' => 'La commande a changé entre-temps. Actualisez la page.',
                ]);
            }

            $previous = $lockedOrder->status;
            $lockedOrder->update(['status' => $nextStatus]);
            $lockedOrder->statusLogs()->create([
                'status' => $nextStatus,
                'user_id' => $actor->id,
                'note' => $note ?? ('Commande ' . Order::STATUSES[$previous] . ' → ' . Order::STATUSES[$nextStatus]),
            ]);
        });

        $order->refresh();

        $courier = $nextStatus === 'ready' ? $this->dispatch->dispatch($order) : null;

        $this->notifyCustomer($order, $nextStatus);

        return $courier;
    }

    private function notifyCustomer(Order $order, string $status): void
    {
        if (!$order->email) {
            return;
        }

        $details = match ($status) {
            'received' => 'Nous avons bien reçu votre commande.',
            'confirmed' => 'Le restaurant a confirmé votre commande.',
            'preparing' => 'Le restaurant prépare votre commande.',
            'ready' => $order->isPickup()
                ? 'Votre commande est prête à être récupérée.'
                : 'Votre commande est prête. Nous recherchons un livreur à proximité.',
            'delivering' => 'Votre livreur est en route avec votre commande.',
            'done' => 'Votre commande a été livrée. Bon appétit !',
            'cancelled' => 'Votre commande a été annulée.',
            default => Order::STATUSES[$status] ?? $status,
        };

        try {
            Mail::raw(
                "Bonjour {$order->customer_name},\n\n{$details}\n\n"
                . 'Suivez votre commande : ' . route('order.show', $order->reference),
                function ($message) use ($order, $status): void {
                    $message->to($order->email)
                        ->subject('Commande ' . $order->reference . ' — ' . (Order::STATUSES[$status] ?? $status));
                }
            );
        } catch (Throwable $exception) {
            Log::error('Could not send order status notification.', [
                'order_id' => $order->id,
                'status' => $status,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
