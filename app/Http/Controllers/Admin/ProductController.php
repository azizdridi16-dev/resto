<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(protected AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = (int) $request->query('category', 0);
        $status = (string) $request->query('status', '');

        $query = Product::with('category')->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if ($status === 'available') $query->where('available', true);
        if ($status === 'unavailable') $query->where('available', false);
        if ($status === 'featured') $query->where('is_featured', true);

        return view('admin.products.index', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::orderBy('sort_order')->get(),
            'filters' => compact('search', 'categoryId', 'status'),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);

        $product = Product::create($this->prepare($request, $validated));

        $this->audit->log('product_created', 'Product', $product->id, $product->name);

        return redirect()->route('admin.products.index')->with('success', 'Produit créé.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product);

        $product->update($this->prepare($request, $validated));

        $this->audit->log('product_updated', 'Product', $product->id, $product->name);

        return redirect()->route('admin.products.index')->with('success', 'Produit mis à jour.');
    }

    /**
     * Toggle availability without deleting (history-preserving, §9.1).
     */
    public function toggle(Product $product): RedirectResponse
    {
        $product->update(['available' => !$product->available]);

        $this->audit->log('product_toggled', 'Product', $product->id,
            $product->name . ' → ' . ($product->available ? 'disponible' : 'indisponible'));

        return back()->with('success', "« {$product->name} » est maintenant " . ($product->available ? 'disponible' : 'indisponible') . '.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;

        // order_items keep a name/price snapshot, so history survives deletion.
        $product->delete();

        $this->audit->log('product_deleted', 'Product', $product->id, $name);

        return redirect()->route('admin.products.index')->with('success', 'Produit supprimé.');
    }

    /* ------------------------------------------------------------------ */

    protected function validateProduct(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'max:2048'],
            'available' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:40'],
        ], [
            'category_id.required' => 'Choisissez une catégorie.',
            'name.required' => 'Le nom est requis.',
            'price.required' => 'Le prix est requis.',
            'price.numeric' => 'Le prix doit être un nombre.',
            'image.image' => 'Le fichier doit être une image (max 2 Mo).',
        ]);
    }

    protected function prepare(Request $request, array $validated): array
    {
        $data = [
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name'], request()->route('product')?->id),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'available' => $request->boolean('available'),
            'is_featured' => $request->boolean('is_featured'),
            'rating' => $validated['rating'] ?? 4.5,
            'tags' => $validated['tags'] ?? [],
        ];

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('products', 'public');
        }

        return $data;
    }

    protected function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name);
        if ($base === '') $base = 'produit';

        $slug = $base;
        $i = 1;
        while (Product::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
