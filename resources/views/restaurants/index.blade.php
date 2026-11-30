@extends('layouts.app')

@section('title', 'Les restaurants')

@section('content')
<section class="section">
    <div class="container">
        <div class="section-title center">
            <div class="eyebrow">Marketplace</div>
            <h1 class="fw-bold">Les restaurants près de chez vous</h1>
            <p class="text-muted mb-0">
                {{ $totalProducts }} plats disponibles — choisissez un restaurant, remplissez un panier, on s'occupe du reste.
            </p>
        </div>

        {{-- Search --}}
        <form method="GET" action="{{ route('marketplace.index') }}" class="row g-2 justify-content-center mb-4">
            <div class="col-sm-8 col-md-6">
                <label for="q" class="visually-hidden">Rechercher un restaurant</label>
                <input type="search" name="q" id="q" value="{{ $search }}"
                       class="form-control form-control-lg"
                       placeholder="🔍 Rechercher un restaurant, une cuisine, une ville…">
            </div>
            @if($activeCuisine)
                <input type="hidden" name="cuisine" value="{{ $activeCuisine }}">
            @endif
            <div class="col-auto">
                <button class="btn btn-resto btn-lg fw-semibold" type="submit">Rechercher</button>
            </div>
            @if($search || $activeCuisine)
                <div class="col-12 text-center">
                    <a href="{{ route('marketplace.index') }}" class="btn btn-link text-decoration-none">✖️ Effacer les filtres</a>
                </div>
            @endif
        </form>

        {{-- Cuisine chips --}}
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <a href="{{ route('marketplace.index', array_filter(['q' => $search])) }}"
               class="cat-chip {{ !$activeCuisine ? 'active' : '' }}">Toutes les cuisines</a>
            @foreach($cuisines as $cuisine)
                <a href="{{ route('marketplace.index', array_filter(['cuisine' => $cuisine, 'q' => $search])) }}"
                   class="cat-chip {{ $activeCuisine === $cuisine ? 'active' : '' }}">
                    {{ $cuisine }}
                </a>
            @endforeach
        </div>

        {{-- Restaurants --}}
        @if($restaurants->isEmpty())
            <div class="empty-state">
                <span class="icon">🔍</span>
                <h5 class="fw-bold">Aucun restaurant trouvé</h5>
                <p>Essayez un autre mot-clé ou une autre cuisine.</p>
                <a href="{{ route('marketplace.index') }}" class="btn btn-resto">Voir tous les restaurants</a>
            </div>
        @else
            <div class="row g-4">
                @foreach($restaurants as $restaurant)
                    <div class="col-md-6 col-lg-4">
                        <a href="{{ route('marketplace.show', $restaurant->slug) }}" class="text-decoration-none">
                            <div class="card-restaurant">
                                <div class="position-relative">
                                    <img src="{{ asset($restaurant->cover_path ?: 'images/restaurants/cover-delice-dor.svg') }}"
                                         class="card-img-top" alt="{{ $restaurant->name }}" loading="lazy">
                                    @if($restaurant->is_featured)
                                        <span class="badge badge-featured position-absolute top-0 start-0 m-2">⭐ Coup de cœur</span>
                                    @endif
                                    <span class="badge position-absolute top-0 end-0 m-2 bg-dark">
                                        🕐 {{ $restaurant->delivery_minutes }} min
                                    </span>
                                </div>
                                <div class="card-body">
                                    <div class="d-flex align-items-center gap-3">
                                        <img src="{{ asset($restaurant->logo_path ?: 'images/restaurants/logo-delice-dor.svg') }}"
                                             alt="" class="restaurant-logo" loading="lazy">
                                        <div class="flex-grow-1 min-width-0">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <h5 class="fw-bold mb-0 text-dark">{{ $restaurant->name }}</h5>
                                                <span class="text-warning fw-bold small text-nowrap">★ {{ number_format($restaurant->rating, 1) }}</span>
                                            </div>
                                            <small class="text-muted d-block">{{ $restaurant->cuisine }}</small>
                                        </div>
                                    </div>

                                    <div class="d-flex flex-wrap gap-2 mt-3">
                                        <span class="badge badge-cat">📍 {{ $restaurant->city }}</span>
                                        <span class="badge badge-cat">🛵 {{ $restaurant->deliveryLabel() }}</span>
                                        @if($restaurant->min_order > 0)
                                            <span class="badge badge-cat">🧾 min. {{ money($restaurant->min_order) }}</span>
                                        @endif
                                        <span class="badge bg-light text-dark border">{{ $restaurant->products_count }} plats</span>
                                    </div>

                                    <p class="desc mb-0 mt-2">
                                        {{ \Illuminate\Support\Str::limit($restaurant->description, 90) }}
                                    </p>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
