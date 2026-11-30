<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Platform view of the marketplace tenants: create a restaurant, open its
 * manager account, publish or suspend it. The partner never sees this page.
 */
class RestaurantController extends Controller
{
    public function __construct(protected AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $query = Restaurant::withCount(['products', 'users', 'orders']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%")
                    ->orWhere('cuisine', 'like', "%{$search}%");
            });
        }

        return view('admin.restaurants.index', [
            'restaurants' => $query->orderByDesc('active')->orderBy('name')->paginate(12)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.restaurants.form', [
            'restaurant' => new Restaurant(),
            'managers' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRestaurant($request);

        $restaurant = Restaurant::create($this->prepare($validated));

        // The manager account is what the partner uses on /espace-restaurant.
        if ($validated['manager_email'] !== '') {
            User::firstOrCreate(['email' => $validated['manager_email']], [
                'name' => $validated['manager_name'] !== '' ? $validated['manager_name'] : $restaurant->name . ' — Gérant',
                'password' => Hash::make($validated['manager_password']),
                'role' => 'restaurant',
                'restaurant_id' => $restaurant->id,
                'active' => true,
            ]);
        }

        $this->audit->log('restaurant_created', 'Restaurant', $restaurant->id, $restaurant->name);

        return redirect()->route('admin.restaurants.index')
            ->with('success', "Restaurant « {$restaurant->name} » créé.");
    }

    public function edit(Restaurant $restaurant): View
    {
        return view('admin.restaurants.form', [
            'restaurant' => $restaurant,
            'managers' => $restaurant->users()->get(),
        ]);
    }

    public function update(Request $request, Restaurant $restaurant): RedirectResponse
    {
        $validated = $this->validateRestaurant($request, $restaurant);

        $restaurant->update($this->prepare($validated));

        // Rotation of the manager password (only when a new one is typed).
        if (!empty($validated['manager_password'])) {
            $manager = $restaurant->users()->first();

            if ($manager) {
                $manager->update(['password' => Hash::make($validated['manager_password'])]);
            } elseif ($validated['manager_email'] !== '') {
                User::create([
                    'name' => $validated['manager_name'] !== '' ? $validated['manager_name'] : $restaurant->name . ' — Gérant',
                    'email' => $validated['manager_email'],
                    'password' => Hash::make($validated['manager_password']),
                    'role' => 'restaurant',
                    'restaurant_id' => $restaurant->id,
                    'active' => true,
                ]);
            }
        }

        $this->audit->log('restaurant_updated', 'Restaurant', $restaurant->id, $restaurant->name);

        return redirect()->route('admin.restaurants.index')
            ->with('success', 'Restaurant mis à jour.');
    }

    public function toggle(Restaurant $restaurant): RedirectResponse
    {
        $restaurant->update(['active' => !$restaurant->active]);

        $this->audit->log('restaurant_toggled', 'Restaurant', $restaurant->id,
            $restaurant->name . ' → ' . ($restaurant->active ? 'en ligne' : 'hors ligne'));

        return back()->with('success', "« {$restaurant->name} » est maintenant " .
            ($restaurant->active ? 'en ligne' : 'retiré de la marketplace') . '.');
    }

    /* ------------------------------------------------------------------ */

    protected function validateRestaurant(Request $request, ?Restaurant $restaurant = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'cuisine' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:190'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'opening_hours' => ['nullable', 'string', 'max:190'],
            'delivery_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:999'],
            'min_order' => ['required', 'numeric', 'min:0', 'max:9999'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'is_featured' => ['nullable', 'boolean'],
            'active' => ['nullable', 'boolean'],
            'manager_email' => ['nullable', 'email', 'max:190'],
            'manager_name' => ['nullable', 'string', 'max:120'],
            'manager_password' => ['nullable', 'string', 'min:8', 'max:80'],
        ], [
            'name.required' => 'Le nom du restaurant est requis.',
            'manager_password.min' => 'Le mot de passe doit faire au moins 8 caractères.',
        ]);
    }

    protected function prepare(array $validated): array
    {
        $data = [
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name'], request()->route('restaurant')?->id),
            'cuisine' => $validated['cuisine'] ?? null,
            'description' => $validated['description'] ?? null,
            'city' => $validated['city'] ?? 'Tunis',
            'address' => $validated['address'] ?? null,
            'latitude' => $validated['latitude'] ?? null,
            'longitude' => $validated['longitude'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'opening_hours' => $validated['opening_hours'] ?? null,
            'delivery_minutes' => $validated['delivery_minutes'],
            'delivery_fee' => $validated['delivery_fee'],
            'min_order' => $validated['min_order'],
            'rating' => $validated['rating'] ?? 4.5,
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'active' => (bool) ($validated['active'] ?? true),
        ];

        return $data;
    }

    protected function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') $base = 'restaurant';

        $slug = $base;
        $i = 1;
        while (Restaurant::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
