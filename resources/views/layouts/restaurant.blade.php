{{-- Partner restaurant back-office: sidebar + topbar, own data only. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Espace restaurant') — {{ $restaurant->name ?? ($siteName ?? 'Marketplace') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body class="admin-body">

@php
    $latestOrderId = \App\Models\Order::where('restaurant_id', auth()->user()->restaurant_id)->max('id') ?? 0;
@endphp
<div class="d-flex flex-column flex-lg-row">
    {{-- Sidebar --}}
    <aside class="admin-sidebar">
        <div class="brand d-flex align-items-center gap-2">
            <span>
                @if(!empty($restaurant->logo_path))
                    <img src="{{ asset($restaurant->logo_path) }}" alt="" width="26" height="26" class="rounded">
                @else
                    🍴
                @endif
            </span>
            <span>
                {{ $restaurant->name ?? 'Mon restaurant' }}
                <div class="small fw-normal text-white-50" style="font-size:.7rem">Espace restaurant</div>
            </span>
        </div>

        <nav class="nav flex-column py-2">
            <div class="nav-section">Pilotage</div>
            <a class="nav-link {{ request()->routeIs('restaurant.dashboard') ? 'active' : '' }}"
               href="{{ route('restaurant.dashboard') }}">📊 Tableau de bord</a>

            <div class="nav-section">Ma vitrine</div>
            <a class="nav-link {{ request()->routeIs('restaurant.products.*') ? 'active' : '' }}"
               href="{{ route('restaurant.products.index') }}">
                🍕 Mes offres
                @php $offCount = \App\Models\Product::where('restaurant_id', auth()->user()->restaurant_id)->count(); @endphp
                @if($offCount > 0)<span class="badge bg-warning text-dark ms-auto">{{ $offCount }}</span>@endif
            </a>
            <a class="nav-link {{ request()->routeIs('restaurant.orders.*') ? 'active' : '' }}"
               href="{{ route('restaurant.orders.index') }}">
                📦 Commandes
                @php $pending = \App\Models\Order::where('restaurant_id', auth()->user()->restaurant_id)
                        ->whereIn('status', ['received','confirmed'])->count(); @endphp
                @if($pending > 0)<span class="badge bg-warning text-dark ms-auto">{{ $pending }}</span>@endif
            </a>

            <div class="nav-section">Plateforme</div>
            @if($restaurant && $restaurant->active)
                <a class="nav-link" href="{{ route('marketplace.show', $restaurant->slug) }}" target="_blank" rel="noopener">
                    🌐 Ma page publique ↗
                </a>
            @endif
            <a class="nav-link" href="{{ route('marketplace.index') }}" target="_blank" rel="noopener">
                🛍️ La marketplace ↗
            </a>

            <div class="nav-section">Compte</div>
            <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener">🏠 Voir le site ↗</a>
        </nav>
    </aside>

    {{-- Main --}}
    <div class="admin-main d-flex flex-column min-vh-100">
        <header class="admin-topbar d-flex align-items-center justify-content-between gap-3 flex-wrap">
            <div>
                <h1 class="h5 mb-0 fw-bold">@yield('title', 'Tableau de bord')</h1>
                <small class="text-muted">
                    {{ $restaurant->name ?? '' }} — {{ now()->locale('fr')->translatedFormat('l d F Y') }}
                </small>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-warning text-dark">Restaurant partenaire</span>
                <div class="avatar-round">{{ substr(auth()->user()->name, 0, 1) }}</div>
                <div class="d-none d-sm-block">
                    <div class="fw-bold small">{{ auth()->user()->name }}</div>
                    <div class="text-muted" style="font-size:.75rem">{{ auth()->user()->email }}</div>
                </div>
                <form method="POST" action="{{ route('restaurant.logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">Déconnexion</button>
                </form>
            </div>
        </header>

        <div class="p-3 p-lg-4 flex-grow-1">
            @include('partials.flash')
            <div id="new-order-alert" class="alert alert-info d-none" role="status" aria-live="polite"></div>
            @yield('content')
        </div>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
<script>
(() => {
    const alertBox = document.getElementById('new-order-alert');
    let lastId = Number(@json($latestOrderId));
    const check = () => fetch(@json(route('restaurant.orders.new')) + '?after=' + lastId, {
        headers: { 'Accept': 'application/json' },
    })
        .then((response) => response.ok ? response.json() : Promise.reject(new Error('Impossible de vérifier les nouvelles commandes.')))
        .then((data) => {
            for (const order of data.orders || []) {
                lastId = Math.max(lastId, order.id);
                const link = document.createElement('a');
                link.href = order.url;
                link.className = 'alert-link';
                link.textContent = order.reference + ' · ' + order.customer_name;
                const line = document.createElement('div');
                line.append('Nouvelle commande reçue : ', link);
                alertBox.appendChild(line);
                if ('Notification' in window && Notification.permission === 'granted') {
                    new Notification('Nouvelle commande', { body: order.reference + ' · ' + order.customer_name });
                }
                alertBox.classList.remove('d-none');
            }
        })
        .catch((error) => {
            alertBox.textContent = error.message;
            alertBox.classList.remove('d-none', 'alert-info');
            alertBox.classList.add('alert-warning');
        });
    window.setInterval(check, 15000);
})();
</script>
@stack('scripts')
</body>
</html>
