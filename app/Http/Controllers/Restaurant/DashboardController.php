<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Restaurant dashboard: only his own orders and products.
 */
class DashboardController extends Controller
{
    use ManagesOwnRestaurant;

    public function index(): View
    {
        $today = now()->toDateString();
        $rid = $this->restaurantId();

        $stats = [
            'orders_today' => Order::where('restaurant_id', $rid)
                ->whereDate('created_at', $today)->count(),
            'revenue_today' => (float) Order::where('restaurant_id', $rid)
                ->whereDate('created_at', $today)
                ->whereNotIn('status', ['cancelled'])->sum('total'),
            'pending_orders' => Order::where('restaurant_id', $rid)
                ->whereIn('status', ['received', 'confirmed'])->count(),
            'products' => \App\Models\Product::where('restaurant_id', $rid)->count(),
            'products_off' => \App\Models\Product::where('restaurant_id', $rid)
                ->where('available', false)->count(),
            'week_orders' => Order::where('restaurant_id', $rid)
                ->where('created_at', '>=', now()->subDays(7))->count(),
            'week_revenue' => (float) Order::where('restaurant_id', $rid)
                ->where('created_at', '>=', now()->subDays(7))
                ->whereNotIn('status', ['cancelled'])->sum('total'),
        ];

        $recentOrders = Order::where('restaurant_id', $rid)
            ->with('items')->latest()->limit(8)->get();

        $daily = Order::where('restaurant_id', $rid)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->whereNotIn('status', ['cancelled'])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'))
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('SUM(total) as revenue'))
            ->get();

        $chartLabels = [];
        $chartValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $chartLabels[] = now()->subDays($i)->locale('fr')->isoFormat('ddd');
            $row = $daily->firstWhere('day', $date);
            $chartValues[] = $row ? (float) $row->revenue : 0;
        }

        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.restaurant_id', $rid)
            ->where('orders.created_at', '>=', now()->subDays(7))
            ->whereNotIn('orders.status', ['cancelled'])
            ->groupBy('order_items.product_name')
            ->orderByDesc(DB::raw('SUM(order_items.quantity)'))
            ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as sold'))
            ->limit(5)
            ->get();

        return view('restaurant.dashboard', [
            'restaurant' => $this->restaurant(),
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'topProducts' => $topProducts,
        ]);
    }
}
