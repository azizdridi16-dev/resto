@extends('layouts.restaurant')

@section('title', 'Commande ' . $order->reference)

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-3">
        <a href="{{ route('restaurant.orders.index') }}" class="btn btn-ghost btn-sm">← Retour</a>
        <h2 class="h5 fw-bold mb-0">📦 {{ $order->reference }}</h2>
        <span class="badge badge-status bg-{{ $order->statusColor() }} fs-6">{{ $order->statusLabel() }}</span>
    </div>
    <div class="text-muted small">
        Créée le {{ $order->created_at->locale('fr')->translatedFormat('l d F Y à H:i') }}
    </div>
</div>

<div class="row g-3">
    {{-- Items --}}
    <div class="col-lg-7">
        <div class="table-admin p-4 mb-3">
            <h5 class="fw-bold mb-3">🧾 Articles</h5>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th class="text-center">Qté</th>
                            <th class="text-end">PU</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}</td>
                                <td class="text-center fw-bold">{{ $item->quantity }}</td>
                                <td class="text-end">{{ money($item->unit_price) }}</td>
                                <td class="text-end fw-bold">{{ money($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-end text-muted">Sous-total</td>
                            <td class="text-end">{{ money($order->subtotal) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end text-muted">
                                Livraison{{ $order->deliveryZone ? ' — ' . $order->deliveryZone->name : '' }}
                            </td>
                            <td class="text-end">{{ money($order->delivery_fee) }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end fw-bold fs-5">Total</td>
                            <td class="text-end fw-bold fs-5 text-danger">{{ money($order->total) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="small text-muted mt-2">💡 Paiement à effectuer {{ $order->isPickup() ? 'au retrait' : 'à la livraison' }}.</div>
        </div>

        {{-- Status history (F-17) --}}
        <div class="table-admin p-4">
            <h5 class="fw-bold mb-3">🕘 Historique des statuts</h5>
            <ul class="timeline">
                @foreach($order->statusLogs as $log)
                    <li class="done">
                        <div class="step-title">
                            {{ $log->statusLabel() }}
                            <span class="badge bg-light text-muted border ms-1">
                                {{ $log->created_at->locale('fr')->format('d/m H:i') }}
                            </span>
                        </div>
                        <small class="text-muted">
                            {{ $log->note }}
                            @if($log->user) — par <strong>{{ $log->user->name }}</strong> @endif
                        </small>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Customer + status action --}}
    <div class="col-lg-5">
        <div class="table-admin p-4 mb-3">
            <h5 class="fw-bold mb-3">👤 Client</h5>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Nom</span><strong>{{ $order->customer_name }}</strong>
            </div>
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Téléphone</span>
                <a href="tel:{{ $order->phone }}">{{ $order->phone }}</a>
            </div>
            @if($order->email)
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">E-mail</span>
                    <a href="mailto:{{ $order->email }}">{{ $order->email }}</a>
                </div>
            @endif
            <div class="d-flex justify-content-between py-1 small">
                <span class="text-muted">Mode</span><strong>{{ $order->fulfillmentLabel() }}</strong>
            </div>
            @if($order->courier)
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Livreur attribué</span><strong>{{ $order->courier->name }}</strong>
                </div>
            @endif
            @if(!$order->isPickup())
                <div class="py-1 small">
                    <span class="text-muted">Adresse</span>
                    <div><strong>{{ $order->address ?: '—' }}</strong></div>
                    @if($order->deliveryZone)
                        <span class="badge badge-cat">Zone : {{ $order->deliveryZone->name }}
                            ({{ money($order->deliveryZone->fee) }})</span>
                    @endif
                </div>
            @endif
            @if($order->slot)
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-muted">Créneau</span><strong>🕐 {{ $order->slot }}</strong>
                </div>
            @endif
            @if($order->note)
                <div class="py-1 small">
                    <span class="text-muted">Note client</span>
                    <div class="fst-italic">« {{ $order->note }} »</div>
                </div>
            @endif
        </div>

        <div class="table-admin p-4">
            <h5 class="fw-bold mb-3">🔄 Changer le statut (F-16)</h5>
            <form method="POST" action="{{ route('restaurant.orders.status', $order) }}">
                @csrf @method('PATCH')

                <div class="mb-3">
                    <label class="form-label" for="status">Nouveau statut</label>
                    <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" {{ old('status', $order->status) === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="note">Note interne <span class="text-muted fw-normal">(optionnel)</span></label>
                    <textarea class="form-control @error('note') is-invalid @enderror" id="note" name="note" rows="2" maxlength="500"
                              placeholder="Ex : client prévenu par téléphone">{{ old('note') }}</textarea>
                    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @if($statuses)
                    <button class="btn btn-resto w-100 fw-semibold">Mettre à jour le statut</button>
                @else
                    <p class="small text-muted mb-0">Cette étape sera prise en charge par le livreur.</p>
                @endif
            </form>

            <div class="form-text mt-2">
                Chaque changement est horodaté et journalisé avec votre nom (§ F-17).
            </div>
        </div>
    </div>
</div>
@endsection
