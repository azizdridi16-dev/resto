@extends('layouts.restaurant')

@section('title', 'Tableau de bord')

@section('content')
@if(!$restaurant->active)
    <div class="alert alert-warning d-flex align-items-center gap-2">
        ⚠️ Votre restaurant est actuellement <strong>retiré de la marketplace</strong>.
        Les visiteurs ne voient plus votre page. Contactez la plateforme.
    </div>
@endif

{{-- KPI cards --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon" style="background:#fff0e6">📦</div>
            <div>
                <div class="stat-value">{{ $stats['orders_today'] }}</div>
                <div class="stat-label">Commandes aujourd'hui</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon" style="background:#e9f9ef">💰</div>
            <div>
                <div class="stat-value">{{ money($stats['revenue_today']) }}</div>
                <div class="stat-label">Recette du jour</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon" style="background:#fff7dd">⏳</div>
            <div>
                <div class="stat-value">{{ $stats['pending_orders'] }}</div>
                <div class="stat-label">À traiter</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card d-flex align-items-center gap-3">
            <div class="stat-icon" style="background:#eef1ff">🍕</div>
            <div>
                <div class="stat-value">{{ $stats['products'] }}</div>
                <div class="stat-label">Offres publiées</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-xl-4">
        <div class="stat-card">
            <div class="stat-label mb-1">7 derniers jours</div>
            <div class="stat-value">{{ $stats['week_orders'] }}</div>
            <small class="text-muted">commandes · {{ money($stats['week_revenue']) }}</small>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="stat-card">
            <div class="stat-label mb-1">Offres indisponibles</div>
            <div class="stat-value">{{ $stats['products_off'] }}</div>
            <small class="text-muted">masquées au public</small>
        </div>
    </div>
    <div class="col-12 col-xl-4">
        <div class="stat-card d-flex align-items-center justify-content-center gap-2">
            <a href="{{ route('restaurant.products.create') }}" class="btn btn-resto btn-sm">➕ Nouvelle offre</a>
            <a href="{{ route('restaurant.orders.index') }}" class="btn btn-ghost btn-sm">Commandes</a>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Weekly chart --}}
    <div class="col-12">
        <div class="table-admin p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="fw-bold mb-0">Recettes des 7 derniers jours</h5>
                <span class="badge bg-light text-muted">DT / jour</span>
            </div>
            <div class="chart-bars">
                @php $max = max($chartValues); @endphp
                @foreach($chartValues as $i => $value)
                    <div class="bar-wrap">
                        <small class="fw-bold" style="font-size:.68rem;color:#b3541e">
                            {{ $value > 0 ? money($value) : '' }}
                        </small>
                        <div class="bar" style="height: {{ $max > 0 ? max(3, round(($value / $max) * 100)) : 3 }}%"
                             title="{{ $chartLabels[$i] }} : {{ money($value) }}"></div>
                        <div class="bar-label">{{ $chartLabels[$i] }}</div>
                    </div>
                @endforeach
            </div>

            @if($topProducts->isNotEmpty())
                <hr>
                <h6 class="fw-bold mb-2">🏆 Ventes de la semaine</h6>
                <div class="d-flex flex-wrap gap-2">
                    @foreach($topProducts as $index => $p)
                        <span class="badge bg-light text-dark border">
                            {{ $index + 1 }}. {{ $p->product_name }}
                            <strong class="text-danger">×{{ $p->sold }}</strong>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

</div>

{{-- Recent orders --}}
<div class="table-admin mt-3">
    <div class="d-flex justify-content-between align-items-center p-3 pb-0">
        <h5 class="fw-bold mb-0">Commandes récentes</h5>
        <a href="{{ route('restaurant.orders.index') }}" class="btn btn-sm btn-ghost">Toutes les commandes →</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Client</th>
                    <th>Mode</th>
                    <th>Articles</th>
                    <th class="text-end">Total</th>
                    <th>Statut</th>
                    <th>Heure</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentOrders as $order)
                    <tr>
                        <td><code>{{ $order->reference }}</code></td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->isPickup() ? '🥡' : '🚚' }}</td>
                        <td>{{ $order->items->sum('quantity') }}</td>
                        <td class="text-end fw-bold">{{ money($order->total) }}</td>
                        <td><span class="badge badge-status bg-{{ $order->statusColor() }}">{{ $order->statusLabel() }}</span></td>
                        <td class="text-muted small">{{ $order->created_at->format('H:i') }}</td>
                        <td class="text-end">
                            <a href="{{ route('restaurant.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">Voir</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Aucune commande pour le moment.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
