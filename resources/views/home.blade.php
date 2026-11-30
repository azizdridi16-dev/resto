@extends('layouts.app')

@section('title', 'Accueil')

@section('content')
{{-- F-01: hero with essential info + order / contact CTAs --}}
<section class="hero" style="background-image: url('{{ asset('images/hero.svg') }}')">
    <div class="container">
        <div class="hero-content">
            <span class="hero-badge mb-3">⭐ Restaurant de quartier depuis 1998</span>
            <h1 class="fw-bold mb-3">Une cuisine du monde<br>généreuse, prête pour vous</h1>
            <p class="lead mb-4">
                Commandez en ligne pour un retrait sans attente ou une livraison à domicile,
                ou contactez-nous pour toute demande particulière.
            </p>
            <div class="d-flex flex-wrap gap-3">
                <a href="{{ route('menu') }}" class="btn btn-resto btn-lg px-4 fw-semibold">🛒 Commander</a>
                <a href="{{ route('contact') }}" class="btn btn-outline-light btn-lg px-4 fw-semibold">✉️ Nous contacter</a>
            </div>
            <div class="d-flex flex-wrap gap-4 mt-4 small">
                <span>🕐 {{ str_replace("\n", ' · ', \App\Models\BusinessSetting::get('opening_hours')) }}</span>
            </div>
        </div>
    </div>
</section>

{{-- Quick info strips --}}
<section class="section pb-0">
    <div class="container">
        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="info-strip text-center">
                    <div class="icon mx-auto">⚡</div>
                    <h6 class="fw-bold mb-1">Commande rapide</h6>
                    <p class="small text-muted mb-0">Panier validé en 3 étapes</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="info-strip text-center">
                    <div class="icon mx-auto">🚚</div>
                    <h6 class="fw-bold mb-1">Livraison</h6>
                    <p class="small text-muted mb-0">Zones et frais affichés avant de payer</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="info-strip text-center">
                    <div class="icon mx-auto">🥡</div>
                    <h6 class="fw-bold mb-1">Retrait sur place</h6>
                    <p class="small text-muted mb-0">Choisissez votre créneau</p>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="info-strip text-center">
                    <div class="icon mx-auto">🤖</div>
                    <h6 class="fw-bold mb-1">Assistant IA</h6>
                    <p class="small text-muted mb-0">Trouvez l'offre idéale en discutant</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Categories --}}
<section class="section">
    <div class="container">
        <div class="section-title">
            <div class="eyebrow">Notre carte</div>
            <h2 class="fw-bold">Explorez par catégorie</h2>
        </div>

        <div class="row g-4">
            @forelse($categories as $category)
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="{{ route('menu', ['cat' => $category->slug]) }}" class="text-decoration-none">
                        <div class="card-product text-center">
                            <img src="{{ asset($category->image_path ?: 'images/cat-plats.svg') }}"
                                 class="card-img-top" alt="{{ $category->name }}" loading="lazy">
                            <div class="card-body justify-content-center">
                                <h6 class="fw-bold mb-1 text-dark">{{ $category->name }}</h6>
                                <span class="small text-muted">{{ $category->products_count }} plats</span>
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12">
                    <div class="empty-state">
                        <span class="icon">🍽️</span>
                        <p>La carte arrive très prochainement.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>

{{-- Featured products --}}
<section class="section pt-0">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end section-title">
            <div>
                <div class="eyebrow">Les incontournables</div>
                <h2 class="fw-bold mb-0">Coups de cœur du chef</h2>
            </div>
            <a href="{{ route('menu') }}" class="btn btn-ghost">Voir toute la carte →</a>
        </div>

        <div class="row g-4">
            @forelse($featured as $product)
                <div class="col-sm-6 col-lg-4">
                    <div class="card-product">
                        <div class="position-relative">
                            <img src="{{ asset($product->image_path ?: 'images/prod-margherita.svg') }}"
                                 class="card-img-top" alt="{{ $product->name }}" loading="lazy">
                            <span class="badge badge-featured position-absolute top-0 end-0 m-2">⭐ {{ $product->category?->name ?? 'Plat' }}</span>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <h5 class="fw-bold mb-1">{{ $product->name }}</h5>
                                <span class="price text-nowrap">{{ money($product->price) }}</span>
                            </div>
                            <p class="desc mb-3">{{ $product->description }}</p>
                            <form action="{{ route('cart.add') }}" method="POST" class="ajax-add mt-auto">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="btn btn-resto w-100 fw-semibold">➕ Ajouter au panier</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="empty-state">
                        <span class="icon">👨‍🍳</span>
                        <p>Nos plats arrivent — revenez très vite !</p>
                        <a href="{{ route('menu') }}" class="btn btn-resto">Voir la carte</a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>

{{-- Best sellers --}}
@if($bestSellers->isNotEmpty())
<section class="section pt-0">
    <div class="container">
        <div class="section-title">
            <div class="eyebrow">Le favori des habitués</div>
            <h2 class="fw-bold">Les plus commandés</h2>
        </div>
        <div class="row g-4">
            @foreach($bestSellers as $index => $product)
                <div class="col-6 col-lg-3">
                    <div class="card-soft p-3 h-100 d-flex flex-column">
                        <img src="{{ asset($product->image_path ?: 'images/prod-margherita.svg') }}"
                             class="rounded-3 mb-3" style="height:130px;object-fit:cover;width:100%"
                             alt="{{ $product->name }}" loading="lazy">
                        <h6 class="fw-bold mb-1">{{ $index + 1 }}. {{ $product->name }}</h6>
                        <span class="small text-muted mb-2">{{ $product->category?->name }}</span>
                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <strong class="text-danger">{{ money($product->price) }}</strong>
                            <form action="{{ route('cart.add') }}" method="POST" class="ajax-add">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <button type="submit" class="btn btn-resto btn-sm">Ajouter</button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- Contact CTA --}}
<section class="section pt-0">
    <div class="container">
        <div class="card-soft p-4 p-md-5 d-flex flex-md-row flex-column align-items-center gap-4"
             style="background:linear-gradient(135deg,#2b1d16,#7a4a2b);color:#fff">
            <div class="flex-grow-1">
                <h3 class="fw-bold" style="color:#fff">Une demande particulière ?</h3>
                <p class="mb-0 opacity-75">
                    Écrivez-nous et notre équipe vous répondra rapidement.
                </p>
            </div>
            <a href="{{ route('contact') }}" class="btn btn-warning btn-lg px-4 fw-semibold text-nowrap">
                ✉️ Nous contacter
            </a>
        </div>
    </div>
</section>
@endsection
