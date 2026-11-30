@extends('layouts.admin')

@section('title', 'Restaurants partenaires')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form method="GET" action="{{ route('admin.restaurants.index') }}" class="d-flex flex-wrap gap-2">
        <label for="q" class="visually-hidden">Rechercher</label>
        <input type="search" name="q" id="q" value="{{ $search }}"
               class="form-control" placeholder="🔍 Nom, ville ou cuisine…" style="width:260px">
        <button class="btn btn-ghost">Filtrer</button>
        @if($search)
            <a href="{{ route('admin.restaurants.index') }}" class="btn btn-link text-decoration-none">Réinitialiser</a>
        @endif
    </form>

    <a href="{{ route('admin.restaurants.create') }}" class="btn btn-resto fw-semibold">➕ Nouveau restaurant</a>
</div>

<div class="alert alert-light border small py-2">
    🏪 La marketplace affiche uniquement les restaurants <strong>actifs</strong>.
    Chaque gérant se connecte sur <code>/espace-restaurant</code> avec son propre compte.
</div>

<div class="table-admin">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width:70px">Logo</th>
                    <th>Nom</th>
                    <th>Cuisine</th>
                    <th>Ville</th>
                    <th class="text-center">Offres</th>
                    <th class="text-center">Commandes</th>
                    <th class="text-center">Gérants</th>
                    <th class="text-center">En ligne</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($restaurants as $restaurant)
                    <tr>
                        <td>
                            <img src="{{ asset($restaurant->logo_path ?: 'images/restaurants/logo-delice-dor.svg') }}"
                                 alt="" style="width:42px;height:42px;object-fit:cover;border-radius:10px" loading="lazy">
                        </td>
                        <td>
                            <strong>{{ $restaurant->name }}</strong>
                            @if($restaurant->is_featured)
                                <span class="badge badge-featured ms-1">⭐</span>
                            @endif
                            <div class="small text-muted">★ {{ number_format($restaurant->rating, 1) }} ·
                                min. {{ money($restaurant->min_order) }}</div>
                        </td>
                        <td class="small">{{ $restaurant->cuisine ?: '—' }}</td>
                        <td class="small">{{ $restaurant->city }}</td>
                        <td class="text-center">{{ $restaurant->products_count }}</td>
                        <td class="text-center">{{ $restaurant->orders_count }}</td>
                        <td class="text-center">
                            @forelse($restaurant->users as $manager)
                                <span class="badge bg-light text-dark border" title="{{ $manager->email }}">
                                    {{ $manager->name }}
                                </span>
                            @empty
                                <span class="text-muted small">—</span>
                            @endforelse
                        </td>
                        <td class="text-center">
                            <form action="{{ route('admin.restaurants.toggle', $restaurant) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent" title="Basculer la visibilité">
                                    <span class="badge {{ $restaurant->active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $restaurant->active ? 'Oui' : 'Non' }}
                                    </span>
                                </button>
                            </form>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('marketplace.show', $restaurant->slug) }}"
                               class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener">Voir ↗</a>
                            <a href="{{ route('admin.restaurants.edit', $restaurant) }}"
                               class="btn btn-sm btn-outline-primary">Modifier</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-5 text-muted">
                            Aucun restaurant. Créez le premier partenaire de la marketplace.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $restaurants->links() }}</div>
@endsection
