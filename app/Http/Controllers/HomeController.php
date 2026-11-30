<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categories = Category::where('active', true)
            ->withCount(['products' => fn ($q) => $q->where('available', true)])
            ->orderBy('sort_order')
            ->get();

        $featured = Product::where('available', true)
            ->where('is_featured', true)
            ->with('category')
            ->orderBy('orders_count', 'desc')
            ->limit(6)
            ->get();

        // Fallback: if no product is flagged featured, show best-sellers.
        if ($featured->count() < 3) {
            $featured = Product::where('available', true)
                ->with('category')
                ->orderByDesc('orders_count')
                ->orderByDesc('rating')
                ->limit(6)
                ->get();
        }

        $bestSellers = Product::where('available', true)
            ->with('category')
            ->orderByDesc('orders_count')
            ->limit(4)
            ->get();

        return view('home', [
            'categories' => $categories,
            'featured' => $featured,
            'bestSellers' => $bestSellers,
            'settings' => BusinessSetting::defaults(),
        ]);
    }

    public function about(): View
    {
        return view('about', [
            'settings' => BusinessSetting::defaults(),
            'categories' => Category::where('active', true)->orderBy('sort_order')->get(),
        ]);
    }
}
