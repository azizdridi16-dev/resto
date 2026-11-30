{{-- Administration layout: sidebar + topbar, role-aware navigation. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Administration') — {{ $siteName ?? 'Restaurant' }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body class="admin-body">

<div class="d-flex flex-column flex-lg-row">
    {{-- Sidebar --}}
    <aside class="admin-sidebar">
        <div class="brand d-flex align-items-center gap-2">
            <span>🍽️</span>
            <span>
                {{ $siteName ?? 'Restaurant' }}
                <div class="small fw-normal text-white-50" style="font-size:.7rem">Espace administration</div>
            </span>
        </div>

        <nav class="nav flex-column py-2">
            <div class="nav-section">Pilotage</div>
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
               href="{{ route('admin.dashboard') }}">📊 Tableau de bord</a>

            @can('manage', 'orders')
                <div class="nav-section">Traitement</div>
                <a class="nav-link {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}"
                   href="{{ route('admin.orders.index') }}">
                    📦 Commandes
                    @php $pending = \App\Models\Order::whereIn('status', ['received','confirmed'])->count(); @endphp
                    @if($pending > 0)<span class="badge bg-warning text-dark ms-auto">{{ $pending }}</span>@endif
                </a>
                <a class="nav-link {{ request()->routeIs('admin.messages.*') ? 'active' : '' }}"
                   href="{{ route('admin.messages.index') }}">
                    ✉️ Messages
                    @php $unread = \App\Models\ContactMessage::where('read', false)->count(); @endphp
                    @if($unread > 0)<span class="badge bg-danger ms-auto">{{ $unread }}</span>@endif
                </a>
            @endcan

            @can('manage', 'products')
                <div class="nav-section">Catalogue</div>
                <a class="nav-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}"
                   href="{{ route('admin.products.index') }}">🍕 Produits</a>
                <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}"
                   href="{{ route('admin.categories.index') }}">📂 Catégories</a>
            @endcan

            @can('manage', 'restaurants')
                <div class="nav-section">Marketplace</div>
                <a class="nav-link {{ request()->routeIs('admin.restaurants.*') ? 'active' : '' }}"
                   href="{{ route('admin.restaurants.index') }}">
                    🏪 Restaurants
                    @php $tenants = \App\Models\Restaurant::count(); @endphp
                    @if($tenants > 0)<span class="badge bg-light text-dark ms-auto">{{ $tenants }}</span>@endif
                </a>
            @endcan

            @can('manage', 'settings')
                <div class="nav-section">Configuration</div>
                <a class="nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}"
                   href="{{ route('admin.settings') }}">⚙️ Paramètres & zones</a>
            @endcan

            @can('manage', 'users')
                <div class="nav-section">Sécurité</div>
                <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
                   href="{{ route('admin.users.index') }}">👥 Utilisateurs</a>
                <a class="nav-link {{ request()->routeIs('admin.audit') ? 'active' : '' }}"
                   href="{{ route('admin.audit') }}">🧾 Journal d'audit</a>
            @endcan

            <div class="nav-section">Site</div>
            <a class="nav-link" href="{{ route('marketplace.index') }}" target="_blank" rel="noopener">🛍️ Marketplace ↗</a>
            <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener">🌐 Voir le site ↗</a>
        </nav>
    </aside>

    {{-- Main --}}
    <div class="admin-main d-flex flex-column min-vh-100">
        <header class="admin-topbar d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div>
                <h1 class="h5 mb-0 fw-bold">@yield('title', 'Tableau de bord')</h1>
                <small class="text-muted">{{ now()->locale('fr')->translatedFormat('l d F Y') }}</small>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-{{ auth()->user()->isAdmin() ? 'primary' : 'success' }}">
                    {{ auth()->user()->isAdmin() ? 'Administrateur' : 'Employé' }}
                </span>
                <div class="avatar-round">{{ substr(auth()->user()->name, 0, 1) }}</div>
                <div class="d-none d-sm-block">
                    <div class="fw-bold small">{{ auth()->user()->name }}</div>
                    <div class="text-muted" style="font-size:.75rem">{{ auth()->user()->email }}</div>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">Déconnexion</button>
                </form>
            </div>
        </header>

        <div class="p-3 p-lg-4 flex-grow-1">
            @include('partials.flash')
            @yield('content')
        </div>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
