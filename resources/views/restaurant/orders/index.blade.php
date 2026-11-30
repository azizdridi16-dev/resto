@extends('layouts.restaurant')

@section('title', 'Mes commandes')

@section('content')
{{-- Status filter tabs --}}
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('restaurant.orders.index') }}"
       class="cat-chip {{ $filters['status'] === '' ? 'active' : '' }}">
        Toutes <span class="small">({{ $counts->sum() }})</span>
    </a>
    @foreach($statuses as $key => $label)
        <a href="{{ route('restaurant.orders.index', ['status' => $key]) }}"
           class="cat-chip {{ $filters['status'] === $key ? 'active' : '' }}">
            {{ $label }} <span class="small">({{ $counts[$key] ?? 0 }})</span>
        </a>
    @endforeach
</div>

<form method="GET" action="{{ route('restaurant.orders.index') }}" class="d-flex gap-2 mb-3 flex-wrap">
    @if($filters['status'])
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
    @endif
    <label for="q" class="visually-hidden">Rechercher</label>
    <input type="search" name="q" id="q" value="{{ $filters['search'] }}"
           class="form-control" style="width:280px"
           placeholder="🔍 Référence (CMD-…), nom ou téléphone">
    <button class="btn btn-ghost">Rechercher</button>
    @if($filters['search'])
        <a href="{{ route('restaurant.orders.index') }}" class="btn btn-link text-decoration-none">Effacer</a>
    @endif
</form>

<div class="alert alert-light border small py-2">
    🏪 Seules les commandes passées sur
    <a href="{{ route('marketplace.show', $restaurant->slug) }}" target="_blank" rel="noopener">votre page</a>
    apparaissent ici.
</div>

<div class="table-admin">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Référence</th>
                    <th>Client</th>
                    <th>Contact</th>
                    <th>Mode</th>
                    <th>Créneau</th>
                    <th>Articles</th>
                    <th class="text-end">Total</th>
                    <th>Statut</th>
                    <th>Reçue</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td><code class="fw-bold">{{ $order->reference }}</code></td>
                        <td>{{ $order->customer_name }}</td>
                        <td class="small text-muted">{{ $order->phone }}</td>
                        <td>
                            @if($order->isPickup())
                                🥡 Retrait
                            @else
                                🚚 Livraison
                                <div class="small text-muted">{{ $order->deliveryZone?->name }}</div>
                            @endif
                        </td>
                        <td class="small">{{ $order->slot ?: '—' }}</td>
                        <td class="text-center">{{ $order->items->sum('quantity') }}</td>
                        <td class="text-end fw-bold">{{ money($order->total) }}</td>
                        <td>
                            <span class="badge badge-status bg-{{ $order->statusColor() }}">
                                {{ $order->statusLabel() }}
                            </span>
                        </td>
                        <td class="small text-muted">
                            {{ $order->created_at->locale('fr')->format('d/m H:i') }}
                        </td>
                        <td class="text-end">
                            <a href="{{ route('restaurant.orders.show', $order) }}" class="btn btn-sm btn-resto">Traiter</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            Aucune commande{{ $filters['status'] ? ' avec ce statut' : '' }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $orders->links() }}</div>
@endsection
