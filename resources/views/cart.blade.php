@extends('layouts.app')

@section('title', 'Panier')

{{-- The integrated checkout makes this page very tall: hide the footer here only
     so it can never overlap the order form. --}}
@section('hide_footer', true)

@section('content')
<section class="section">
    <div class="container">
        <div class="section-title">
            <div class="eyebrow">Panier &amp; commande</div>
            <h1 class="fw-bold">🛒 Votre panier</h1>
            @isset($restaurant)
                @if($restaurant)
                    <p class="text-muted mb-0">
                        🏪 Commande chez
                        <a href="{{ route('marketplace.show', $restaurant->slug) }}" class="fw-bold">
                            {{ $restaurant->name }}
                        </a>
                        — un panier ne contient qu'un seul restaurant.
                    </p>
                @endif
            @endisset
        </div>

        @if($lines->isEmpty())
            <div class="empty-state">
                <span class="icon">🛒</span>
                <h4 class="fw-bold">Votre panier est vide</h4>
                <p>Parcourez notre carte et ajoutez vos plats préférés.</p>
                <a href="{{ route('menu') }}" class="btn btn-resto btn-lg fw-semibold">Voir la carte</a>
            </div>
        @else
            <div class="row g-4">
                <div class="col-lg-7">
                    {{-- Étape 1 : articles du panier --}}
                    <div class="card-soft p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">🛍️ Vos articles</h5>
                            <span class="small text-muted">
                                {{ $lines->where('valid', true)->sum('quantity') }} article(s)
                            </span>
                        </div>

                        <div class="d-flex flex-column gap-3">
                            @foreach($lines as $line)
                                @php $product = $line['product']; @endphp
                                <div class="cart-line">
                                    <div class="d-flex flex-wrap align-items-center gap-3">
                                        <img src="{{ asset($product->image_path ?: 'images/prod-margherita.svg') }}"
                                             alt="{{ $product->name }}"
                                             style="width:76px;height:60px;object-fit:cover;border-radius:10px" loading="lazy">

                                        <div class="flex-grow-1" style="min-width:180px">
                                            <h6 class="fw-bold mb-0">{{ $product->name }}</h6>
                                            <small class="text-muted">
                                                {{ $product->category?->name }} ·
                                                {{ money($product->price) }} / unité
                                            </small>
                                            @unless($line['valid'])
                                                <div class="text-danger small fw-semibold mt-1">
                                                    ⚠️ Ce produit n'est plus disponible — il sera retiré à la validation.
                                                </div>
                                            @endunless
                                        </div>

                                        @if($line['valid'])
                                            <form action="{{ route('cart.update') }}" method="POST" class="d-flex align-items-center gap-2">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                <div class="qty-stepper">
                                                    <button type="button" data-step="-1" data-target="qty-{{ $product->id }}" aria-label="Diminuer">−</button>
                                                    <label for="qty-{{ $product->id }}" class="visually-hidden">Quantité de {{ $product->name }}</label>
                                                    <input type="number" id="qty-{{ $product->id }}" name="quantity"
                                                           value="{{ $line['quantity'] }}" min="0" max="99"
                                                           onchange="this.form.submit()">
                                                    <button type="button" data-step="1" data-target="qty-{{ $product->id }}" aria-label="Augmenter">+</button>
                                                </div>
                                                <button type="submit" class="btn btn-sm btn-ghost" title="Mettre à jour">✓</button>
                                            </form>

                                            <strong class="text-nowrap" style="min-width:90px;text-align:right">
                                                {{ money($line['line_total']) }}
                                            </strong>

                                            <form action="{{ route('cart.remove') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle"
                                                        aria-label="Retirer {{ $product->name }}" title="Retirer">✕</button>
                                            </form>
                                        @else
                                            <form action="{{ route('cart.remove') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Retirer</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                            <form action="{{ route('cart.clear') }}" method="POST" class="align-self-start">
                                @csrf
                                <button type="submit" class="btn btn-link text-danger text-decoration-none small p-0">
                                    🗑️ Vider le panier
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Étape 2 : formulaire de commande intégré --}}
                    <div class="card-soft p-4">
                        <h5 class="fw-bold mb-1">🧾 Finaliser la commande</h5>
                        <p class="small text-muted mb-3">
                            Renseignez vos coordonnées et validez — les montants sont recalculés côté serveur.
                        </p>

                        <form method="POST" action="{{ route('checkout.store') }}" id="checkout-form" novalidate>
                            @csrf

                            {{-- F-10: coordinates --}}
                            <div class="mb-4">
                                <h6 class="fw-bold mb-3">👤 Vos coordonnées <span class="text-danger">*</span></h6>

                                <div class="mb-3">
                                    <label class="form-label" for="name">Nom complet <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                                           id="name" name="name" value="{{ old('name') }}" required maxlength="120"
                                           autocomplete="name" placeholder="Jean Dupont">
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label" for="phone">Téléphone <span class="text-danger">*</span></label>
                                        <input type="tel" class="form-control @error('phone') is-invalid @enderror"
                                               id="phone" name="phone" value="{{ old('phone') }}" required
                                               autocomplete="tel" placeholder="06 12 34 56 78">
                                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="email">E-mail <span class="text-muted fw-normal">(optionnel)</span></label>
                                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                                               id="email" name="email" value="{{ old('email') }}"
                                               autocomplete="email" placeholder="jean@exemple.fr">
                                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                            </div>

                            <hr class="border-secondary-subtle">

                            {{-- F-11: fulfillment mode --}}
                            <div class="mb-4">
                                <h6 class="fw-bold mb-3">📦 Mode de réception <span class="text-danger">*</span></h6>

                                @error('fulfillment_type')
                                    <div class="alert alert-danger py-2 small">{{ $message }}</div>
                                @enderror

                                <div class="row g-3">
                                    @if($pickupEnabled)
                                        <div class="col-sm-6">
                                            <label class="mode-option d-block {{ old('fulfillment_type', $defaultMode) === 'pickup' ? 'selected' : '' }}">
                                                <input type="radio" name="fulfillment_type" value="pickup"
                                                       class="d-none" {{ old('fulfillment_type', $defaultMode) === 'pickup' ? 'checked' : '' }}>
                                                <div class="fs-4">🥡</div>
                                                <div class="fw-bold">Retrait sur place</div>
                                                <div class="small text-muted">Gratuit — au comptoir</div>
                                            </label>
                                        </div>
                                    @endif

                                    @if($deliveryEnabled)
                                        <div class="col-sm-6">
                                            <label class="mode-option d-block {{ old('fulfillment_type') === 'delivery' ? 'selected' : '' }}">
                                                <input type="radio" name="fulfillment_type" value="delivery"
                                                       class="d-none" {{ old('fulfillment_type') === 'delivery' ? 'checked' : '' }}>
                                                <div class="fs-4">🚚</div>
                                                <div class="fw-bold">Livraison à domicile</div>
                                                <div class="small text-muted">Selon votre zone</div>
                                            </label>
                                        </div>
                                    @endif
                                </div>

                                @error('cart')
                                    <div class="alert alert-danger py-2 small mt-3 mb-0">{{ $message }}</div>
                                @enderror

                                {{-- F-12: address + zone (only for delivery) --}}
                                <div data-delivery-only class="{{ old('fulfillment_type') === 'delivery' ? '' : 'd-none' }} mt-4">
                                    <div class="mb-3">
                                        <label class="form-label" for="address">Adresse de livraison <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('address') is-invalid @enderror"
                                               id="address" name="address" value="{{ old('address') }}"
                                               maxlength="255" placeholder="12 rue des Lilas, Bât. B, 3e étage">
                                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="mb-2">
                                        <label class="form-label" for="delivery_zone_id">Zone de livraison <span class="text-danger">*</span></label>
                                        <select class="form-select @error('delivery_zone_id') is-invalid @enderror"
                                                id="delivery_zone_id" name="delivery_zone_id">
                                            <option value="">— Choisissez votre zone —</option>
                                            @foreach($zones as $zone)
                                                <option value="{{ $zone->id }}"
                                                        data-fee="{{ $zone->fee }}"
                                                        {{ old('delivery_zone_id') == $zone->id ? 'selected' : '' }}>
                                                    {{ $zone->name }} — {{ $zone->fee > 0 ? money($zone->fee) : 'gratuit' }}
                                                    @if($zone->min_order > 0)
                                                        (min. {{ money($zone->min_order) }})
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('delivery_zone_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        @if($zones->isEmpty())
                                            <div class="form-text text-warning">Aucune zone de livraison configurée — le retrait est possible.</div>
                                        @endif
                                    </div>
                                    <div class="form-text">Les frais apparaîtront dans le récapitulatif avant validation.</div>
                                </div>
                            </div>

                            <hr class="border-secondary-subtle">

                            {{-- F-13: desired slot + note + consent --}}
                            <div>
                                <h6 class="fw-bold mb-3">🕐 Créneau &amp; note</h6>

                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label" for="slot">Heure de retrait / livraison</label>
                                        <select class="form-select" id="slot" name="slot">
                                            <option value="">Sans préférence</option>
                                            @foreach($slots as $slotTime)
                                                <option value="{{ $slotTime }}" {{ old('slot') === $slotTime ? 'selected' : '' }}>
                                                    {{ $slotTime }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="form-text">Selon nos horaires d'ouverture du jour.</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label" for="note">Note pour la cuisine <span class="text-muted fw-normal">(optionnel)</span></label>
                                        <textarea class="form-control" id="note" name="note" rows="2" maxlength="1000"
                                                  placeholder="Sans piment, allergies, code porte…">{{ old('note') }}</textarea>
                                    </div>
                                </div>

                                <div class="form-check mt-3">
                                    <input class="form-check-input @error('accept') is-invalid @enderror"
                                           type="checkbox" name="accept" id="accept" value="1"
                                           {{ old('accept') ? 'checked' : '' }} required>
                                    <label class="form-check-label small" for="accept">
                                        J'accepte que mes coordonnées soient utilisées uniquement pour traiter
                                        cette commande. <span class="text-danger">*</span>
                                    </label>
                                    @error('accept')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- F-14: recap + submit --}}
                <div class="col-lg-5">
                    <div class="summary-card">
                        <h5 class="fw-bold mb-3">📋 Récapitulatif</h5>

                        @foreach($lines->where('valid', true) as $line)
                            <div class="d-flex justify-content-between gap-2 py-1 small">
                                <span>
                                    <strong>{{ $line['quantity'] }}×</strong>
                                    {{ $line['product']->name }}
                                </span>
                                <span class="text-nowrap">{{ money($line['line_total']) }}</span>
                            </div>
                        @endforeach

                        @if($invalidLines->isNotEmpty())
                            <div class="alert alert-warning py-2 small mt-2 mb-2">
                                ⚠️ {{ $invalidLines->count() }} article(s) indisponible(s) seront retirés.
                            </div>
                        @endif

                        <div id="subtotal" data-value="{{ $subtotal }}" class="d-none"></div>

                        <div class="summary-row border-top mt-2 pt-2">
                            <span>Sous-total</span>
                            <strong>{{ money($subtotal) }}</strong>
                        </div>
                        <div class="summary-row">
                            <span>Frais de livraison</span>
                            <strong id="delivery-fee">0,000 DT</strong>
                        </div>
                        <div class="summary-row total">
                            <span>Total</span>
                            <span id="total-amount">{{ money($subtotal) }}</span>
                        </div>

                        <button type="submit" form="checkout-form" class="btn btn-resto w-100 fw-semibold mt-3 py-2 fs-6">
                            ✅ Confirmer la commande
                        </button>

                        <a href="{{ route('menu') }}" class="btn btn-ghost w-100 mt-2">Continuer mes achats</a>

                        <p class="small text-muted text-center mt-3 mb-0">
                            Paiement à la réception (espèces, CB, tickets restaurant).<br>
                            Vous recevrez une référence unique de commande.
                        </p>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>

@push('scripts')
<script>
    // Highlight the selected mode card (progressive enhancement)
    document.querySelectorAll('input[name="fulfillment_type"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.mode-option').forEach((el) => el.classList.remove('selected'));
            radio.closest('.mode-option').classList.add('selected');
        });
    });
</script>
@endpush
@endsection
