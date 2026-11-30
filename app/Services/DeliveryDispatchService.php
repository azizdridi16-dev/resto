<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeliveryDispatchService
{
    private const MAX_DISTANCE_KM = 15;

    public function dispatchReadyOrders(): void
    {
        $staleBefore = now()->subMinutes(2);

        Order::where('status', 'ready')
            ->where('fulfillment_type', 'delivery')
            ->whereNotNull('courier_id')
            ->whereHas('courier', fn ($query) => $query->where(function ($query) use ($staleBefore) {
                $query->whereNull('last_seen_at')
                    ->orWhere('last_seen_at', '<', $staleBefore)
                    ->orWhereNull('location_updated_at')
                    ->orWhere('location_updated_at', '<', $staleBefore);
            }))
            ->update(['courier_id' => null]);

        Order::where('status', 'ready')
            ->where('fulfillment_type', 'delivery')
            ->whereNull('courier_id')
            ->orderBy('created_at')
            ->limit(50)
            ->get()
            ->each(fn (Order $order) => $this->dispatch($order));
    }

    public function dispatch(Order $order): ?User
    {
        if ($order->status !== 'ready' || $order->fulfillment_type !== 'delivery' || $order->courier_id) {
            return null;
        }

        $restaurant = Restaurant::find($order->restaurant_id);
        if (!$restaurant || $restaurant->latitude === null || $restaurant->longitude === null) {
            return null;
        }

        $drivers = User::where('role', 'driver')
            ->where('active', true)
            ->where('available', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('last_seen_at', '>=', now()->subMinutes(2))
            ->where('location_updated_at', '>=', now()->subMinutes(2))
            ->get()
            ->map(fn (User $driver) => [
                'driver' => $driver,
                'distance' => $this->distanceKm(
                    (float) $restaurant->latitude,
                    (float) $restaurant->longitude,
                    (float) $driver->latitude,
                    (float) $driver->longitude,
                ),
            ])
            ->filter(fn (array $candidate) => $candidate['distance'] <= self::MAX_DISTANCE_KM)
            ->sortBy('distance');

        foreach ($drivers as $candidate) {
            $assigned = DB::transaction(function () use ($order, $candidate, $restaurant): bool {
                $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
                $driver = User::whereKey($candidate['driver']->id)->lockForUpdate()->first();

                if (!$lockedOrder || !$driver
                    || $lockedOrder->status !== 'ready'
                    || $lockedOrder->courier_id !== null
                    || !$driver->active
                    || !$driver->available
                    || !$driver->last_seen_at
                    || $driver->last_seen_at->lt(now()->subMinutes(2))
                    || !$driver->location_updated_at
                    || $driver->location_updated_at->lt(now()->subMinutes(2))
                    || $driver->latitude === null
                    || $driver->longitude === null
                    || $this->distanceKm(
                        (float) $restaurant->latitude,
                        (float) $restaurant->longitude,
                        (float) $driver->latitude,
                        (float) $driver->longitude,
                    ) > self::MAX_DISTANCE_KM) {
                    return false;
                }

                $hasActiveDelivery = Order::where('courier_id', $driver->id)
                    ->whereIn('status', ['ready', 'delivering'])
                    ->exists();

                if ($hasActiveDelivery) {
                    return false;
                }

                $lockedOrder->update(['courier_id' => $driver->id]);
                $lockedOrder->statusLogs()->create([
                    'status' => 'ready',
                    'user_id' => null,
                    'note' => "Livreur {$driver->name} affecté à " . number_format($candidate['distance'], 1, ',', '') . ' km.',
                ]);

                return true;
            });

            if ($assigned) {
                return $candidate['driver'];
            }
        }

        return null;
    }

    private function distanceKm(float $latitudeA, float $longitudeA, float $latitudeB, float $longitudeB): float
    {
        $latitudeDelta = deg2rad($latitudeB - $latitudeA);
        $longitudeDelta = deg2rad($longitudeB - $longitudeA);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeA)) * cos(deg2rad($latitudeB)) * sin($longitudeDelta / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
