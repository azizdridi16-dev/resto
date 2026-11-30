<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\DeliveryDispatchService;
use App\Services\OrderWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function showLogin(): View|\Illuminate\Http\RedirectResponse
    {
        if (Auth::check() && Auth::user()->isDriver()) {
            return redirect()->route('driver.dashboard');
        }

        return view('driver.login');
    }

    public function login(Request $request): \Illuminate\Http\RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $key = 'driver|' . Str::slug($request->ip()) . '|' . strtolower($credentials['email']);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives. Réessayez dans ' . RateLimiter::availableIn($key) . ' secondes.',
            ]);
        }

        if (!Auth::attempt($credentials, $request->boolean('remember'))
            || !Auth::user()->active
            || !Auth::user()->isDriver()) {
            Auth::logout();
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Identifiants livreur invalides.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('driver.dashboard'));
    }

    public function logout(Request $request): \Illuminate\Http\RedirectResponse
    {
        $driver = $request->user();
        if ($driver->deliveryOrders()->whereIn('status', ['ready', 'delivering'])->exists()) {
            return back()->with('error', 'Terminez la livraison en cours avant de vous déconnecter.');
        }

        $driver->update(['available' => false, 'last_seen_at' => now()]);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('driver.login')->with('success', 'Vous êtes déconnecté.');
    }

    public function index(DeliveryDispatchService $dispatch): View
    {
        $dispatch->dispatchReadyOrders();

        return view('driver.dashboard', [
            'driver' => request()->user(),
            'orders' => $this->activeOrders(),
        ]);
    }

    public function heartbeat(Request $request, DeliveryDispatchService $dispatch): JsonResponse
    {
        $validated = $request->validate([
            'available' => ['required', 'boolean'],
            'latitude' => ['required_if:available,1', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['required_if:available,1', 'nullable', 'numeric', 'between:-180,180'],
        ]);

        $driver = $request->user();
        if (!$validated['available'] && $driver->deliveryOrders()->whereIn('status', ['ready', 'delivering'])->exists()) {
            return response()->json([
                'message' => 'Terminez ou récupérez votre livraison en cours avant de vous déconnecter.',
            ], 422);
        }

        $driver->update([
            'available' => $validated['available'],
            'latitude' => $validated['latitude'] ?? $driver->latitude,
            'longitude' => $validated['longitude'] ?? $driver->longitude,
            'last_seen_at' => now(),
            'location_updated_at' => isset($validated['latitude']) ? now() : $driver->location_updated_at,
        ]);

        if ($driver->available) {
            $dispatch->dispatchReadyOrders();
        }

        return response()->json([
            'available' => $driver->available,
            'orders' => $this->activeOrders()->map(fn (Order $order) => $this->orderPayload($order)),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function orders(Request $request, DeliveryDispatchService $dispatch): JsonResponse
    {
        $request->user()->forceFill(['last_seen_at' => now()])->save();
        $dispatch->dispatchReadyOrders();

        return response()->json([
            'orders' => $this->activeOrders()->map(fn (Order $order) => $this->orderPayload($order)),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function updateStatus(
        Request $request,
        Order $order,
        OrderWorkflowService $workflow
    ): \Illuminate\Http\RedirectResponse {
        abort_unless((int) $order->courier_id === (int) $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:delivering,done'],
        ]);

        $workflow->changeStatus($order, $validated['status'], $request->user());

        return back()->with('success', 'Livraison mise à jour : ' . $order->refresh()->statusLabel() . '.');
    }

    private function activeOrders()
    {
        return Order::with(['items', 'restaurant'])
            ->where('courier_id', request()->user()->id)
            ->whereIn('status', ['ready', 'delivering'])
            ->orderBy('created_at')
            ->get();
    }

    private function orderPayload(Order $order): array
    {
        return [
            'id' => $order->id,
            'reference' => $order->reference,
            'customer_name' => $order->customer_name,
            'phone' => $order->phone,
            'address' => $order->address,
            'status' => $order->status,
            'status_label' => $order->statusLabel(),
            'restaurant' => $order->restaurant?->name,
            'restaurant_address' => $order->restaurant?->address,
            'items' => $order->items->map(fn ($item) => "{$item->quantity}× {$item->product_name}")->all(),
        ];
    }
}
