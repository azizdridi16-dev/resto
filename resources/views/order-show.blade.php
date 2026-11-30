@extends('layouts.app')

@section('title', 'Commande ' . $order->reference)

@section('content')
<section class="section" id="order-tracking"
         data-status-url="{{ route('order.status', $order->reference) }}">
    <div class="container" style="max-width:860px">

        {{-- Colorful dynamic confirmation: shown right after checkout and kept
             while the order is still "received" (submitted to the restaurant,
             waiting for the driver's WhatsApp message). --}}
        @if(session('order_submitted') || $order->status === 'received')
            <div class="order-submitted-banner mb-4" role="status" aria-live="polite">
                <div class="osb-glow" aria-hidden="true"></div>
                <div class="osb-emoji" aria-hidden="true">✅</div>
                <div class="osb-body">
                    <h2 class="osb-title">Votre commande a été soumise au restaurant !</h2>
                    <p class="osb-text mb-0">
                        Maintenant, attendez un message <strong>WhatsApp</strong> du livreur 🟢.
                        Nous vous prévenons dès que votre commande part.
                    </p>
                </div>
                <div class="osb-badge" aria-hidden="true">🟢</div>
            </div>
        @endif

        <div class="text-center mb-4">
            <div style="font-size:3.5rem">🎉</div>
            <h1 class="fw-bold">Merci {{ $order->customer_name }} !</h1>
            <p class="text-muted mb-0">Conservez précieusement votre référence de commande.</p>
        </div>

        <div class="reference-box mb-4">
            <div class="small text-uppercase fw-bold text-muted mb-1">Référence de commande</div>
            <div class="ref">{{ $order->reference }}</div>
            <button class="btn btn-sm btn-ghost mt-2"
                    onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $order->reference }}'); window.__restoToast && window.__restoToast('Référence copiée !')">
                📋 Copier
            </button>
        </div>

        <div class="row g-4">
            <div class="col-md-6">
                <div class="card-soft p-4 h-100">
                    <h5 class="fw-bold mb-3">📦 Statut</h5>
                    <div class="mb-3">
                        <span id="order-status-badge" class="badge badge-status bg-{{ $order->statusColor() }} fs-6">
                            {{ $order->statusLabel() }}
                        </span>
                    </div>

                    @if(!$order->isPickup())
                        <p id="delivery-dispatch-status" class="small text-muted" role="status" aria-live="polite">
                            @if($order->status === 'delivering')
                                Votre livreur est en route.
                            @elseif($order->courier_id)
                                Un livreur est affecté à votre commande.
                            @else
                                Nous recherchons un livreur disponible à proximité.
                            @endif
                        </p>
                    @endif
                    <button type="button" class="btn btn-outline-primary btn-sm" id="order-notifications">
                        🔔 Activer les notifications
                    </button>
                    <p class="small text-muted mt-2" id="order-notification-status" role="status"></p>

                    <ul class="timeline mt-3" id="order-timeline">
                        @foreach($timeline as $step)
                            <li class="{{ $step['done'] ? 'done' : '' }} {{ $step['current'] ? 'current' : '' }}">
                                <div class="step-title">{{ $step['label'] }}</div>
                                @if($step['current'])
                                    <small class="text-muted">Étape en cours</small>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card-soft p-4 h-100">
                    <h5 class="fw-bold mb-3">🧾 Détail</h5>

                    @foreach($order->items as $item)
                        <div class="d-flex justify-content-between small py-1">
                            <span>{{ $item->quantity }}× {{ $item->product_name }}</span>
                            <span>{{ money($item->line_total) }}</span>
                        </div>
                    @endforeach

                    <div class="d-flex justify-content-between small py-1 border-top mt-2 pt-2">
                        <span>Sous-total</span>
                        <strong>{{ money($order->subtotal) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between small py-1">
                        <span>{{ $order->fulfillmentLabel() }}{{ $order->delivery_fee > 0 ? ' (' . money($order->delivery_fee) . ')' : '' }}</span>
                        <strong>{{ money($order->delivery_fee) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between fw-bold fs-5 pt-2 border-top mt-1">
                        <span>Total</span>
                        <span class="text-danger">{{ money($order->total) }}</span>
                    </div>

                    <hr>

                    <div class="small">
                        <div><strong>👤</strong> {{ $order->customer_name }}</div>
                        <div><strong>📞</strong> {{ $order->phone }}</div>
                        @if($order->email)<div><strong>✉️</strong> {{ $order->email }}</div>@endif
                        <div><strong>📦</strong> {{ $order->fulfillmentLabel() }}
                            @if($order->isPickup() && $order->slot) — créneau {{ $order->slot }} @endif
                        </div>
                        @if(!$order->isPickup() && $order->address)
                            <div><strong>📍</strong> {{ $order->address }}
                                @if($order->deliveryZone) ({{ $order->deliveryZone->name }}) @endif
                            </div>
                        @endif
                        <div class="text-muted mt-1">Créée le {{ $order->created_at->format('d/m/Y à H:i') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="alert alert-info mt-4">
            <strong>➡️ Prochaine étape :</strong>
            @if($order->status === 'received')
                le restaurant reçoit votre commande et la confirme. Le livreur vous contactera par WhatsApp pour la livraison.
            @else
                votre commande progresse — le statut ci-dessus se met à jour en temps réel.
            @endif
        </div>

        <div class="d-flex flex-wrap gap-2 justify-content-center mt-4">
            <a href="{{ route('menu') }}" class="btn btn-resto">🛒 Continuer mes achats</a>
            <a href="{{ route('contact') }}" class="btn btn-ghost">✉️ Nous contacter</a>
            <a href="{{ route('home') }}" class="btn btn-ghost">🏠 Accueil</a>
        </div>
    </div>
</section>
@endsection
