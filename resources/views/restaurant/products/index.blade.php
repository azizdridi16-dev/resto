@extends('layouts.restaurant')

@section('title', 'Mes offres')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="GET" action="{{ route('restaurant.products.index') }}" class="d-flex flex-wrap gap-2">
        <label for="q" class="visually-hidden">Rechercher</label>
        <input type="search" name="q" id="q" value="{{ $filters['search'] }}"
               class="form-control" placeholder="🔍 Nom ou description…" style="width:220px">

        <label for="category" class="visually-hidden">Catégorie</label>
        <select name="category" id="category" class="form-select" style="width:180px">
            <option value="0">Toutes catégories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ $filters['categoryId'] == $category->id ? 'selected' : '' }}>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>

        <label for="status" class="visually-hidden">Statut</label>
        <select name="status" id="status" class="form-select" style="width:160px">
            <option value="">Tous statuts</option>
            <option value="available" {{ $filters['status'] === 'available' ? 'selected' : '' }}>En ligne</option>
            <option value="unavailable" {{ $filters['status'] === 'unavailable' ? 'selected' : '' }}>Masquées</option>
            <option value="featured" {{ $filters['status'] === 'featured' ? 'selected' : '' }}>Coup de cœur</option>
        </select>

        <button class="btn btn-ghost">Filtrer</button>
        @if($filters['search'] || $filters['categoryId'] || $filters['status'])
            <a href="{{ route('restaurant.products.index') }}" class="btn btn-link text-decoration-none">Réinitialiser</a>
        @endif
    </form>

    <a href="{{ route('restaurant.products.create') }}" class="btn btn-resto fw-semibold">➕ Nouvelle offre</a>
</div>

<div class="alert alert-light border small py-2">
    💡 Ces offres apparaissent sur
    <a href="{{ route('marketplace.show', $restaurant->slug) }}" target="_blank" rel="noopener">votre page publique</a>
    et sur la <a href="{{ route('marketplace.index') }}" target="_blank" rel="noopener">marketplace</a>.
</div>

<div class="table-admin">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width:70px">Image</th>
                    <th>Nom</th>
                    <th>Catégorie</th>
                    <th class="text-end">Prix</th>
                    <th class="text-center">En ligne</th>
                    <th class="text-center">Coup de cœur</th>
                    <th class="text-center">Ventes</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                    <tr>
                        <td>
                            <img src="{{ asset($product->image_path ?: 'images/prod-margherita.svg') }}"
                                 alt="{{ $product->name }}"
                                 style="width:52px;height:40px;object-fit:cover;border-radius:8px" loading="lazy">
                        </td>
                        <td>
                            <strong>{{ $product->name }}</strong>
                            @if($product->tags)
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    @foreach($product->tags as $tag)
                                        <span class="badge bg-light text-muted border">{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td><span class="badge badge-cat">{{ $product->category?->name }}</span></td>
                        <td class="text-end fw-bold">{{ money($product->price) }}</td>
                        <td class="text-center">
                            <form action="{{ route('restaurant.products.toggle', $product) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent"
                                        title="Basculer la visibilité">
                                    <span class="badge {{ $product->available ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $product->available ? 'Oui' : 'Non' }}
                                    </span>
                                </button>
                            </form>
                        </td>
                        <td class="text-center">{{ $product->is_featured ? '⭐' : '—' }}</td>
                        <td class="text-center">{{ $product->orders_count }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('restaurant.products.edit', $product) }}"
                               class="btn btn-sm btn-outline-primary">Modifier</a>
                            <form action="{{ route('restaurant.products.destroy', $product) }}" method="POST"
                                  class="d-inline"
                                  onsubmit="return confirm('Supprimer « {{ $product->name }} » ?\n\nL\'historique des commandes sera conservé (nom et prix figés).')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Suppr.</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            Aucune offre pour l'instant. Créez votre première offre pour apparaître sur la marketplace.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $products->links() }}
</div>
@endsection
