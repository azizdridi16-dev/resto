<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Espace livreur — {{ $driver->name }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="admin-body">
<main class="container py-4" style="max-width:1000px">
    @include('partials.flash')
    <header class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">🛵 Bonjour {{ $driver->name }}</h1>
            <p class="text-muted mb-0">Les livraisons proches de votre position apparaissent ici.</p>
        </div>
        <form method="POST" action="{{ route('driver.logout') }}">
            @csrf
            <button class="btn btn-outline-danger">Déconnexion</button>
        </form>
    </header>

    <section class="table-admin p-4 mb-4" id="driver-presence"
             data-presence-url="{{ route('driver.heartbeat') }}"
             data-orders-url="{{ route('driver.orders.active') }}"
             data-csrf="{{ csrf_token() }}"
             data-available="{{ $driver->available ? '1' : '0' }}">
        <button type="button" class="btn btn-outline-primary btn-sm mb-3" id="driver-notifications">
            🔔 Activer les notifications de livraison
        </button>
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="driver-available"
                   @checked($driver->available)>
            <label class="form-check-label fw-bold" for="driver-available">Disponible pour les livraisons</label>
        </div>
        <p class="small text-muted mb-0 mt-2" id="driver-location-status" role="status" aria-live="polite">
            Autorisez la localisation et gardez cette page ouverte pour apparaître comme livreur proche.
        </p>
    </section>

    <h2 class="h4 fw-bold mb-3">Mes livraisons</h2>
    <div id="driver-orders" aria-live="polite">
        @forelse($orders as $order)
            <article class="table-admin p-4 mb-3" data-delivery-id="{{ $order->id }}">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <h3 class="h5 fw-bold">{{ $order->reference }} · {{ $order->statusLabel() }}</h3>
                    <span class="badge bg-warning text-dark">{{ $order->restaurant?->name }}</span>
                </div>
                <p class="mb-1"><strong>Client :</strong> {{ $order->customer_name }} · <a href="tel:{{ $order->phone }}">{{ $order->phone }}</a></p>
                <p class="mb-2"><strong>Adresse :</strong> {{ $order->address }}</p>
                @if($order->restaurant?->address)
                    <p class="small text-muted">À récupérer chez {{ $order->restaurant->name }} : {{ $order->restaurant->address }}</p>
                @endif
                <ul class="small">
                    @foreach($order->items as $item)
                        <li>{{ $item->quantity }}× {{ $item->product_name }}</li>
                    @endforeach
                </ul>
                <div class="d-flex gap-2">
                    @if($order->status === 'ready')
                        <form method="POST" action="{{ route('driver.orders.status', $order) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="delivering">
                            <button class="btn btn-resto">📦 Récupérée — commencer la livraison</button>
                        </form>
                    @else
                        <a class="btn btn-outline-primary" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($order->address) }}"
                           target="_blank" rel="noopener">Ouvrir l’itinéraire</a>
                        <form method="POST" action="{{ route('driver.orders.status', $order) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="done">
                            <button class="btn btn-success">✅ Livraison effectuée</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty-state" id="driver-empty">
                <span class="icon">🛵</span>
                <p>Aucune livraison attribuée. Restez disponible et à proximité d’un restaurant.</p>
            </div>
        @endforelse
    </div>
</main>

<script>
(() => {
    const root = document.getElementById('driver-presence');
    const availability = document.getElementById('driver-available');
    const locationStatus = document.getElementById('driver-location-status');
    const notificationButton = document.getElementById('driver-notifications');
    const ordersRoot = document.getElementById('driver-orders');
    const csrf = root.dataset.csrf;
    let position = null;
    let previousOrderIds = new Set(Array.from(ordersRoot.querySelectorAll('[data-delivery-id]'), (el) => el.dataset.deliveryId));
    let watchId = null;

    notificationButton.addEventListener('click', async () => {
        if (!('Notification' in window)) {
            locationStatus.textContent = 'Les notifications ne sont pas prises en charge par ce navigateur.';
            return;
        }
        const permission = await Notification.requestPermission();
        locationStatus.textContent = permission === 'granted'
            ? 'Notifications de livraison activées.'
            : 'Autorisation refusée ; les livraisons resteront visibles sur cette page.';
    });

    function renderOrders(orders) {
        const ids = new Set(orders.map((order) => String(order.id)));
        for (const order of orders) {
            if (!previousOrderIds.has(String(order.id)) && 'Notification' in window && Notification.permission === 'granted') {
                new Notification('Nouvelle livraison', { body: order.reference + ' · ' + (order.restaurant || '') });
            }
        }
        previousOrderIds = ids;
        if (!orders.length) {
            ordersRoot.innerHTML = '<div class="empty-state"><span class="icon">🛵</span><p>Aucune livraison attribuée. Restez disponible et à proximité d’un restaurant.</p></div>';
            return;
        }
        ordersRoot.replaceChildren(...orders.map((order) => {
            const card = document.createElement('article');
            card.className = 'table-admin p-4 mb-3';
            const title = document.createElement('h3');
            title.className = 'h5 fw-bold';
            title.textContent = order.reference + ' · ' + order.status_label;
            const restaurant = document.createElement('p');
            restaurant.textContent = 'Restaurant : ' + (order.restaurant || '—') + (order.restaurant_address ? ' · ' + order.restaurant_address : '');
            const customer = document.createElement('p');
            customer.textContent = 'Client : ' + order.customer_name + ' · ' + order.phone;
            const address = document.createElement('p');
            address.textContent = 'Adresse : ' + (order.address || '—');
            card.append(title, restaurant, customer, address);
            if (order.status === 'ready') {
                card.append(makeStatusForm(order.id, 'delivering', '📦 Récupérée — commencer la livraison'));
            } else {
                const directions = document.createElement('a');
                directions.className = 'btn btn-outline-primary me-2';
                directions.href = 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(order.address || '');
                directions.target = '_blank';
                directions.rel = 'noopener';
                directions.textContent = 'Ouvrir l’itinéraire';
                card.append(directions, makeStatusForm(order.id, 'done', '✅ Livraison effectuée'));
            }
            return card;
        }));
    }

    function makeStatusForm(orderId, status, label) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/espace-livreur/commandes/' + encodeURIComponent(orderId) + '/statut';
        form.className = 'd-inline';
        for (const [name, value] of [['_token', csrf], ['_method', 'PATCH'], ['status', status]]) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            form.appendChild(input);
        }
        const button = document.createElement('button');
        button.className = status === 'done' ? 'btn btn-success' : 'btn btn-resto';
        button.textContent = label;
        form.appendChild(button);
        return form;
    }

    async function sendPresence() {
        if (availability.checked && !position) return;
        const response = await fetch(root.dataset.presenceUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({
                available: availability.checked,
                latitude: position?.latitude,
                longitude: position?.longitude,
            }),
        });
        const data = await response.json();
        if (!response.ok) {
            const error = new Error(data.message || 'Mise à jour de disponibilité impossible.');
            error.status = response.status;
            throw error;
        }
        if (data.orders) renderOrders(data.orders);
        locationStatus.textContent = availability.checked
            ? 'En ligne — votre position est actualisée automatiquement.'
            : 'Hors ligne — vous ne recevrez plus de livraisons.';
    }

    function startLocation() {
        if (!availability.checked) {
            if (watchId !== null) navigator.geolocation.clearWatch(watchId);
            watchId = null;
            sendPresence().catch((error) => {
                locationStatus.textContent = error.message;
                if (error.status === 422) {
                    availability.checked = true;
                    startLocation();
                }
            });
            return;
        }
        if (!navigator.geolocation) {
            availability.checked = false;
            locationStatus.textContent = 'La géolocalisation n’est pas prise en charge par ce navigateur.';
            sendPresence().catch((error) => { locationStatus.textContent = error.message; });
            return;
        }
        locationStatus.textContent = 'Recherche de votre position…';
        watchId = navigator.geolocation.watchPosition((coords) => {
            position = coords.coords;
            sendPresence().catch((error) => { locationStatus.textContent = error.message; });
        }, () => {
            locationStatus.textContent = 'Position indisponible. Autorisez la géolocalisation pour recevoir les livraisons.';
            availability.checked = false;
            sendPresence().catch((error) => {
                locationStatus.textContent = error.message;
                if (error.status === 422) {
                    availability.checked = true;
                }
            });
        }, { enableHighAccuracy: true, maximumAge: 15000, timeout: 20000 });
    }

    availability.addEventListener('change', startLocation);
    if (availability.checked) startLocation();
    window.setInterval(() => {
        if (availability.checked && position) {
            sendPresence().catch((error) => { locationStatus.textContent = error.message; });
        }
    }, 30000);
    window.setInterval(() => {
        fetch(root.dataset.ordersUrl, { headers: { 'Accept': 'application/json' } })
            .then((response) => response.ok ? response.json() : Promise.reject(new Error('Actualisation impossible.')))
            .then((data) => renderOrders(data.orders || []))
            .catch((error) => { locationStatus.textContent = error.message; });
    }, 15000);
})();
</script>
</body>
</html>
