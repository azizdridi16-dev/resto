@extends('layouts.app')

@section('title', $restaurant->name)

@section('content')
{{-- Cover header --}}
<header class="restaurant-cover">
    <img src="{{ asset($restaurant->cover_path ?: 'images/restaurants/cover-delice-dor.svg') }}"
         alt="" class="restaurant-cover-img" loading="lazy">
    <div class="restaurant-cover-overlay"></div>
    <div class="container position-relative">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="{{ route('marketplace.index') }}" class="text-white-50">Restaurants</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page">{{ $restaurant->name }}</li>
            </ol>
        </nav>
    </div>
</header>

<section class="section pt-4">
    <div class="container">
        {{-- Restaurant identity --}}
        <div class="table-admin p-4 mb-4 restaurant-identity">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <img src="{{ asset($restaurant->logo_path ?: 'images/restaurants/logo-delice-dor.svg') }}"
                     alt="{{ $restaurant->name }}" class="restaurant-logo-lg" loading="lazy">
                <div class="flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="h3 fw-bold mb-0">{{ $restaurant->name }}</h1>
                        @if($restaurant->is_featured)
                            <span class="badge badge-featured">⭐ Coup de cœur</span>
                        @endif
                        <span class="badge bg-success">Ouvert</span>
                    </div>
                    <div class="text-muted small mt-1">
                        {{ $restaurant->cuisine }} · 📍 {{ $restaurant->address }}, {{ $restaurant->city }}
                        @if($restaurant->opening_hours) · 🕐 {{ $restaurant->opening_hours }} @endif
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-light text-dark border fs-6">★ {{ number_format($restaurant->rating, 1) }}</span>
                    <span class="badge bg-light text-dark border fs-6">🛵 {{ $restaurant->delivery_minutes }} min</span>
                    <span class="badge bg-light text-dark border fs-6">🛵 {{ $restaurant->deliveryLabel() }}</span>
                    @if($restaurant->min_order > 0)
                        <span class="badge bg-light text-dark border fs-6">🧾 min. {{ money($restaurant->min_order) }}</span>
                    @endif
                </div>
            </div>

            @if($restaurant->description)
                <p class="mb-0 mt-3 text-muted">{{ $restaurant->description }}</p>
            @endif
        </div>

        @if($products->isEmpty())
            <div class="empty-state">
                <span class="icon">🍽️</span>
                <h5 class="fw-bold">Le menu arrive bientôt</h5>
                <p>Ce restaurant n'a encore publié aucune offre disponible.</p>
                <a href="{{ route('marketplace.index') }}" class="btn btn-resto">Voir les autres restaurants</a>
            </div>
        @else
            {{-- Category anchor chips --}}
            <div class="d-flex flex-wrap gap-2 mb-4">
                @foreach($byCategory as $groupName => $group)
                    <a href="#cat-{{ \Illuminate\Support\Str::slug($groupName) }}" class="cat-chip">
                        {{ $groupName }} <span class="small opacity-75">({{ $group->count() }})</span>
                    </a>
                @endforeach
            </div>

            @foreach($byCategory as $groupName => $group)
                <div class="mb-5" id="cat-{{ \Illuminate\Support\Str::slug($groupName) }}">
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
                                    </div>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start gap-2">
                                            <h5 class="fw-bold mb-1">{{ $product->name }}</h5>
                                            <span class="price text-nowrap">{{ money($product->price) }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="badge badge-cat">{{ $product->category?->name }}</span>
                                            <small class="text-muted">★ {{ number_format($product->rating, 1) }}</small>
                                            @if($product->hasTag('vegetarian'))
                                                <small class="text-success" title="Végétarien">🥬</small>
                                            @endif
                                            @if($product->hasTag('spicy'))
                                                <small class="text-danger" title="Piquant">🌶️</small>
                                            @endif
                                        </div>
                                        <p class="desc mb-3">{{ $product->description }}</p>

                                        <form action="{{ route('cart.add') }}" method="POST" class="ajax-add mt-auto">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-resto w-100 fw-semibold">
                                                ➕ Ajouter au panier
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        @endif

        {{-- Other restaurants --}}
        @if($otherRestaurants->isNotEmpty())
            <div class="mt-5 pt-4 border-top">
                <h3 class="fw-bold mb-3">Vous aimerez aussi</h3>
                <div class="row g-4">
                    @foreach($otherRestaurants as $other)
                        <div class="col-md-4">
                            <a href="{{ route('marketplace.show', $other->slug) }}" class="text-decoration-none">
                                <div class="card-restaurant">
                                    <img src="{{ asset($other->cover_path ?: 'images/restaurants/cover-delice-dor.svg') }}"
                                         class="card-img-top" alt="{{ $other->name }}" loading="lazy">
                                    <div class="card-body d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark">{{ $other->name }}</h6>
                                            <small class="text-muted">{{ $other->cuisine }} · {{ $other->delivery_minutes }} min</small>
                                        </div>
                                        <span class="text-warning fw-bold small">★ {{ number_format($other->rating, 1) }}</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
