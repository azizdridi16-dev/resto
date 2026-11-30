{{-- Public site layout: responsive, Bootstrap 5, French labels. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteName ?? 'Restaurant') — Commande en ligne</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark sticky-top shadow-sm main-nav">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
            <span class="brand-icon">🍽️</span>
            <span>{{ $siteName ?? 'Restaurant' }}</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-auto gap-lg-2">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Accueil</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('marketplace.*') ? 'active' : '' }}" href="{{ route('marketplace.index') }}">🛍️ Restaurants</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">À propos</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact') ? 'active' : '' }}" href="{{ route('contact') }}">Contact</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('cart') }}" class="btn btn-outline-light btn-sm position-relative cart-btn" id="cartButton">
                    🛒 Panier
                    <span class="badge rounded-pill bg-warning text-dark position-absolute top-0 start-100 translate-middle"
                          id="cartCount" style="{{ ($cartCount ?? 0) > 0 ? '' : 'display:none' }}">
                        {{ $cartCount ?? 0 }}
                    </span>
                </a>
                <button class="btn btn-outline-light btn-sm fw-semibold" type="button"
                        data-bs-toggle="modal" data-bs-target="#workspaceLoginModal">
                    Connexion espaces
                </button>
            </div>
        </div>
    </div>
</nav>

<div class="modal fade" id="workspaceLoginModal" tabindex="-1" aria-labelledby="workspaceLoginModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-bold" id="workspaceLoginModalLabel">Choisir votre espace</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body d-grid gap-2">
                <a class="btn btn-outline-dark text-start py-3" href="{{ route('admin.login') }}">
                    <strong>Administration</strong><br>
                    <span class="small text-muted">Accès plateforme et gestion du site</span>
                </a>
                <a class="btn btn-outline-dark text-start py-3" href="{{ route('restaurant.login') }}">
                    <strong>Espace restaurant</strong><br>
                    <span class="small text-muted">Gérer le menu et traiter les commandes</span>
                </a>
                <a class="btn btn-outline-dark text-start py-3" href="{{ route('driver.login') }}">
                    <strong>Espace livreur</strong><br>
                    <span class="small text-muted">Recevoir et effectuer des livraisons</span>
                </a>
            </div>
        </div>
    </div>
</div>

@include('partials.flash')

<main class="flex-grow-1">
    @yield('content')
</main>

@hasSection('hide_footer')
@else
<footer class="footer mt-5 pt-4 pb-3">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <h6 class="text-uppercase fw-bold mb-3">📍 Nous trouver</h6>
                <p class="mb-1 small">{{ \App\Models\BusinessSetting::get('address') }}</p>
                <p class="mb-1 small">📞 {{ \App\Models\BusinessSetting::get('phone') }}</p>
                <p class="mb-0 small">✉️ {{ \App\Models\BusinessSetting::get('email') }}</p>
            </div>
            <div class="col-md-4">
                <h6 class="text-uppercase fw-bold mb-3">🕐 Horaires</h6>
                <p class="small mb-0" style="white-space: pre-line">{{ \App\Models\BusinessSetting::get('opening_hours') }}</p>
            </div>
            <div class="col-md-4">
                <h6 class="text-uppercase fw-bold mb-3">Liens rapides</h6>
                <ul class="list-unstyled small mb-2">
                    <li><a href="{{ route('marketplace.index') }}" class="footer-link">Tous les restaurants</a></li>
                    <li><a href="{{ route('menu') }}" class="footer-link">La carte</a></li>
                    <li><a href="{{ route('cart') }}" class="footer-link">🛒 Mon panier</a></li>
                    <li><a href="{{ route('contact') }}" class="footer-link">Nous contacter</a></li>
                </ul>
                <div class="d-flex gap-2 flex-wrap">
                    <a class="btn btn-outline-light btn-sm rounded-circle" href="{{ \App\Models\BusinessSetting::get('social_facebook') }}" target="_blank" rel="noopener" aria-label="Facebook">f</a>
                    <a class="btn btn-outline-light btn-sm rounded-circle" href="{{ \App\Models\BusinessSetting::get('social_instagram') }}" target="_blank" rel="noopener" aria-label="Instagram">ig</a>
                </div>
            </div>
        </div>
        <hr class="border-secondary my-3">
        <p class="small text-center mb-0 text-white-50">
            © {{ date('Y') }} {{ $siteName ?? 'Restaurant' }} — {{ \App\Models\BusinessSetting::get('footer_note') }}
        </p>
    </div>
</footer>
@endif

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')

{{-- Chatbot is available on every public page (§ présentation de la solution) --}}
@include('partials.chatbot')

</body>
</html>
