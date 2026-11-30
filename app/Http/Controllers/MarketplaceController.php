<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public marketplace (the page every visitor sees, Glovo-style):
 * list every partner restaurant, then open one restaurant's own menu.
 */
class MarketplaceController extends Controller
{
    /**
     * F-02: restaurant directory with live search.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $cuisine = trim((string) $request->query('cuisine', ''));

        $query = Restaurant::where('active', true)
            ->withCount(['products' => fn ($q) => $q->where('available', true)]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('cuisine', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($cuisine !== '') {
            $query->where('cuisine', 'like', "%{$cuisine}%");
        }

        $restaurants = $query->orderByDesc('is_featured')
            ->orderByDesc('rating')
            ->get();

        // Facets for the quick-filter chips (derived from live data).
        $cuisines = Restaurant::where('active', true)
            ->whereNotNull('cuisine')
            ->pluck('cuisine')
            ->flatMap(fn ($c) => array_map('trim', explode(',', $c)))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('restaurants.index', [
            'restaurants' => $restaurants,
            'cuisines' => $cuisines,
            'search' => $search,
            'activeCuisine' => $cuisine,
            'totalProducts' => (int) $restaurants->sum('products_count'),
        ]);
    }

    /**
     * F-03: one restaurant and its own offers, grouped by category.
     */
    public function show(string $slug): View
    {
        $restaurant = Restaurant::where('slug', $slug)
            ->where('active', true)
            ->firstOrFail();

        $products = $restaurant->availableProducts()
            ->with('category')
            ->orderBy('name')
            ->get();

        $byCategory = $products->groupBy(fn ($p) => $p->category?->name ?? 'Autres')
            ->map(fn ($group) => $group->sortBy('name')->values());

        // Categories without any available dish are pointless on the page.
        $emptyCategories = Category::where('active', true)
            ->whereNotIn('id', $products->pluck('category_id')->filter()->unique())
            ->count();

        return view('restaurants.show', [
            'restaurant' => $restaurant,
            'products' => $products,
            'byCategory' => $byCategory,
            'otherRestaurants' => Restaurant::where('active', true)
                ->where('id', '!=', $restaurant->id)
                ->orderByDesc('is_featured')
                ->limit(3)
                ->get(),
        ]);
    }
}
