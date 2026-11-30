@extends('layouts.app')

@section('title', 'La carte')

@section('content')
<section class="section">
    <div class="container">
        <div class="section-title center">
            <div class="eyebrow">F-03 · F-04</div>
            <h1 class="fw-bold">Notre carte</h1>
            <p class="text-muted mb-0">Filtrez par catégorie ou recherchez un plat — tout est en temps réel.</p>
        </div>

        {{-- Search --}}
        <form method="GET" action="{{ route('menu') }}" class="row g-2 justify-content-center mb-4">
            <div class="col-sm-8 col-md-6">
                <label for="q" class="visually-hidden">Rechercher un produit</label>
                <input type="search" name="q" id="q" value="{{ $search }}"
                       class="form-control form-control-lg"
                       placeholder="🔍 Rechercher un plat, un dessert…">
            </div>
            @if($activeCategory)
                <input type="hidden" name="cat" value="{{ $activeCategory->slug }}">
            @endif
            <div class="col-auto">
                <button class="btn btn-resto btn-lg fw-semibold" type="submit">Rechercher</button>
            </div>
            @if($search || $activeCategory)
                <div class="col-12 text-center">
                    <a href="{{ route('menu') }}" class="btn btn-link text-decoration-none">✖️ Effacer les filtres</a>
                </div>
            @endif
        </form>

        {{-- Category chips --}}
        <div class="d-flex flex-wrap justify-content-center gap-2 mb-4">
            <a href="{{ route('menu', array_filter(['q' => $search])) }}"
               class="cat-chip {{ !$activeCategory ? 'active' : '' }}">Tout</a>
            @foreach($categories as $category)
                <a href="{{ route('menu', array_filter(['cat' => $category->slug, 'q' => $search])) }}"
                   class="cat-chip {{ $activeCategory?->id === $category->id ? 'active' : '' }}">
                    {{ $category->name }} <span class="small opacity-75">({{ $category->products_count }})</span>
                </a>
            @endforeach
        </div>

        {{-- Active filter banner --}}
        @if($activeCategory)
            <p class="text-center text-muted mb-4">
                Affichage de la catégorie <strong>{{ $activeCategory->name }}</strong>
                @if($activeCategory->description) — {{ $activeCategory->description }} @endif
            </p>
        @endif

        {{-- Products --}}
        @if($products->isEmpty())
            <div class="empty-state">
                <span class="icon">🔍</span>
                <h5 class="fw-bold">Aucun produit trouvé</h5>
                <p>Essayez un autre mot-clé ou une autre catégorie.</p>
                <a href="{{ route('menu') }}" class="btn btn-resto">Voir toute la carte</a>
            </div>
        @else
            @php
                $grouped = $products->groupBy(fn ($p) => $p->category?->name ?? 'Autres');
            @endphp

            @foreach($grouped as $groupName => $group)
                <div class="mb-5">
                    <h3 class="fw-bold mb-3 d-flex align-items-center gap-2">
                        <span style="width:8px;height:26px;border-radius:4px;background:linear-gradient(180deg,#ff9f1c,#ff6b35);display:inline-block"></span>
                        {{ $groupName }}
                        <span class="badge bg-secondary">{{ $group->count() }}</span>
                    </h3>

                    <div class="row g-4">
                        @foreach($group as $product)
                            <div class="col-md-6 col-lg-4">
                                <div class="card-product">
                                    <div class="position-relative">
                                        <img src="{{ asset($product->image_path ?: 'images/prod-margherita.svg') }}"
                                             class="card-img-top" alt="{{ $product->name }}" loading="lazy">
                                        @if($product->is_featured)
                                            <span class="badge badge-featured position-absolute top-0 start-0 m-2">⭐ Coup de cœur</span>
                                        @endif
                                        @unless($product->available)
                                            <span class="badge badge-out position-absolute top-50 start-50 translate-middle">Indisponible</span>
                                        @endunless
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <h5 class="fw-bold mb-1">{{ $product->name }}</h5>
                                            <span class="price text-nowrap">{{ money($product->price) }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="badge badge-cat">{{ $product->category?->name }}</span>
                                            @if($product->restaurant)
                                                <a href="{{ route('marketplace.show', $product->restaurant->slug) }}"
                                                   class="small text-muted text-decoration-none"
                                                   title="Voir ce restaurant">🏪 {{ $product->restaurant->name }}</a>
                                            @endif
                                            <small class="text-muted">★ {{ number_format($product->rating, 1) }}</small>
                                            @if($product->hasTag('vegetarian'))
                                                <small class="text-success" title="Végétarien">🥬</small>
                                            @endif
                                            @if($product->hasTag('spicy'))
                                                <small class="text-danger" title="Piquant">🌶️</small>
                                            @endif
                                        </div>
                                        <p class="desc mb-3">{{ $product->description }}</p>

                                        @if($product->available)
                                            <form action="{{ route('cart.add') }}" method="POST" class="ajax-add mt-auto">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <button type="submit" class="btn btn-resto w-100 fw-semibold">
                                                    ➕ Ajouter au panier
                                                </button>
                                            </form>
                                        @else
                                            <button class="btn btn-secondary w-100" disabled>Indisponible</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</section>
@endsection
