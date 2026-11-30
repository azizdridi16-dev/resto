<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        $stats = [
            'orders_today' => Order::whereDate('created_at', $today)->count(),
            'revenue_today' => (float) Order::whereDate('created_at', $today)
                ->whereNotIn('status', ['cancelled'])->sum('total'),
            'pending_orders' => Order::whereIn('status', ['received', 'confirmed'])->count(),
            'unread_messages' => ContactMessage::where('read', false)->count(),
            'week_orders' => Order::where('created_at', '>=', now()->subDays(7))->count(),
            'week_revenue' => (float) Order::where('created_at', '>=', now()->subDays(7))
                ->whereNotIn('status', ['cancelled'])->sum('total'),
        ];

        $recentOrders = Order::with('items')->latest()->limit(8)->get();
        // Simple 7-day revenue series for the dashboard chart.
        $daily = Order::where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->whereNotIn('status', ['cancelled'])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'))
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('SUM(total) as revenue'), DB::raw('COUNT(*) as count'))
            ->get();

        $chartLabels = [];
        $chartValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $chartLabels[] = now()->subDays($i)->locale('fr')->isoFormat('ddd');
            $row = $daily->firstWhere('day', $date);
            $chartValues[] = $row ? (float) $row->revenue : 0;
        }

        // Best sellers of the week (feeds the chatbot's popularity ranking too).
        $topProducts = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.created_at', '>=', now()->subDays(7))
            ->whereNotIn('orders.status', ['cancelled'])
            ->groupBy('order_items.product_name')
            ->orderByDesc(DB::raw('SUM(order_items.quantity)'))
            ->select('order_items.product_name', DB::raw('SUM(order_items.quantity) as sold'))
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'topProducts' => $topProducts,
        ]);
    }
}
