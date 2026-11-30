@extends('layouts.app')

@section('title', 'À propos')

@section('content')
<section class="hero" style="min-height:340px;background-image:url('{{ asset('images/about.svg') }}')">
    <div class="container">
        <div class="hero-content">
            <span class="hero-badge mb-3">F-02 · Présentation</span>
            <h1 class="fw-bold">Notre histoire</h1>
            <p class="lead mb-0">you pick your desire and we will do the rest.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="row g-5 align-items-center">
            <div class="col-lg-7">
                <div class="section-title">
                    <div class="eyebrow">Qui sommes-nous</div>
                    <h2 class="fw-bold">Le goût du fait maison</h2>
                </div>
                <p>
                    Fondé en 1998 par une famille passionnée de cuisine, <strong>{{ $siteName ?? \App\Models\BusinessSetting::get('restaurant_name') }}</strong>
                    s'est imposé comme le rendez-vous gourmand du quartier. Notre menu puise ses inspirations
                    dans la cuisine du monde tout en restant fidèle aux produits frais de saison.
                </p>
                <p>
                    Chaque jour, notre équipe prépare les plats à partir de produits sélectionnés auprès de
                    fournisseurs locaux : pains artisanal, viandes marinées maison, légumes de saison et
                    desserts préparés sur place.
                </p>
                <p>
                    Vous souhaitez déguster sur place, emporter votre repas ou le faire livrer ? Notre site
                    vous permet de commander et de réserver en quelques clics, sur ordinateur comme sur
                    smartphone.
                </p>

                <div class="row g-3 mt-2">
                    <div class="col-sm-4">
                        <div class="info-strip text-center">
                            <div class="icon mx-auto">👨‍🍳</div>
                            <h6 class="fw-bold mb-0">25+ ans</h6>
                            <small class="text-muted">d'expérience</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="info-strip text-center">
                            <div class="icon mx-auto">🌱</div>
                            <h6 class="fw-bold mb-0">100%</h6>
                            <small class="text-muted">fait maison</small>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="info-strip text-center">
                            <div class="icon mx-auto">⭐</div>
                            <h6 class="fw-bold mb-0">4.8/5</h6>
                            <small class="text-muted">satisfaction</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card-soft p-4">
                    <h5 class="fw-bold mb-3">📍 Informations pratiques</h5>

                    <div class="d-flex gap-3 mb-3">
                        <div class="icon" style="margin-bottom:0">📍</div>
                        <div>
                            <strong>Adresse</strong>
                            <div class="small text-muted">{{ \App\Models\BusinessSetting::get('address') }}</div>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mb-3">
                        <div class="icon" style="margin-bottom:0">📞</div>
                        <div>
                            <strong>Téléphone</strong>
                            <div class="small text-muted">{{ \App\Models\BusinessSetting::get('phone') }}</div>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mb-3">
                        <div class="icon" style="margin-bottom:0">✉️</div>
                        <div>
                            <strong>E-mail</strong>
                            <div class="small text-muted">{{ \App\Models\BusinessSetting::get('email') }}</div>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <div class="icon" style="margin-bottom:0">🕐</div>
                        <div>
                            <strong>Horaires</strong>
                            <div class="small text-muted" style="white-space:pre-line">{{ \App\Models\BusinessSetting::get('opening_hours') }}</div>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex gap-2">
                        <a href="{{ route('menu') }}" class="btn btn-resto flex-fill">🛒 Commander</a>
                        <a href="{{ route('contact') }}" class="btn btn-ghost flex-fill">✉️ Nous contacter</a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Categories overview --}}
        <div class="mt-5">
            <div class="section-title">
                <div class="eyebrow">Ce que vous trouverez</div>
                <h2 class="fw-bold">Nos univers</h2>
            </div>
            <div class="row g-4">
                @foreach($categories as $category)
                    <div class="col-6 col-md-4 col-lg-3">
                        <a href="{{ route('menu', ['cat' => $category->slug]) }}" class="text-decoration-none">
                            <div class="card-soft p-3 text-center h-100">
                                <img src="{{ asset($category->image_path ?: 'images/cat-plats.svg') }}"
                                     class="rounded-3 mb-2" style="width:100%;height:110px;object-fit:cover"
                                     alt="{{ $category->name }}" loading="lazy">
                                <h6 class="fw-bold text-dark mb-0">{{ $category->name }}</h6>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
@endsection
