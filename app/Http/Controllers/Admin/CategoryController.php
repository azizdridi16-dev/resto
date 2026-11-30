<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(protected AuditLogger $audit)
    {
    }

    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('products')->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'name.required' => 'Le nom de la catégorie est requis.',
            'name.unique' => 'Cette catégorie existe déjà.',
        ]);

        $slug = Str::slug($validated['name']) ?: 'categorie';
        $i = 1;
        $base = $slug;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        $this->audit->log('category_created', 'Category', null, $validated['name']);

        return back()->with('success', 'Catégorie créée.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? $category->sort_order,
        ]);

        $this->audit->log('category_updated', 'Category', $category->id, $category->name);

        return back()->with('success', 'Catégorie mise à jour.');
    }

    public function toggle(Category $category): RedirectResponse
    {
        $category->update(['active' => !$category->active]);

        $this->audit->log('category_toggled', 'Category', $category->id,
            $category->name . ' → ' . ($category->active ? 'active' : 'désactivée'));

        return back()->with('success', 'Visibilité de la catégorie mise à jour.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Impossible de supprimer : des produits sont liés à cette catégorie. Désactivez-la plutôt.');
        }

        $name = $category->name;
        $category->delete();

        $this->audit->log('category_deleted', 'Category', $category->id, $name);

        return back()->with('success', 'Catégorie supprimée.');
    }
}
