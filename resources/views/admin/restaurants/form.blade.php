@extends('layouts.admin')

@section('title', $restaurant->exists ? 'Modifier le restaurant' : 'Nouveau restaurant')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <form method="POST"
              action="{{ $restaurant->exists ? route('admin.restaurants.update', $restaurant) : route('admin.restaurants.store') }}"
              novalidate>
            @csrf
            @if($restaurant->exists) @method('PUT') @endif

            <div class="table-admin p-4">
                <h5 class="fw-bold mb-3">Informations du restaurant</h5>

                <div class="row g-3">
                    <div class="col-sm-8">
                        <label class="form-label" for="name">Nom <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                               id="name" name="name" value="{{ old('name', $restaurant->name) }}"
                               required maxlength="120" placeholder="Pizzeria Napoli">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="city">Ville</label>
                        <input type="text" class="form-control @error('city') is-invalid @enderror"
                               id="city" name="city" value="{{ old('city', $restaurant->city ?? 'Tunis') }}"
                               maxlength="80" placeholder="Tunis">
                        @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3 mt-0">
                    <div class="col-sm-6">
                        <label class="form-label" for="latitude">Latitude du restaurant</label>
                        <input type="number" step="any" min="-90" max="90"
                               class="form-control @error('latitude') is-invalid @enderror"
                               id="latitude" name="latitude" value="{{ old('latitude', $restaurant->latitude) }}"
                               placeholder="36.8065">
                        @error('latitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="longitude">Longitude du restaurant</label>
                        <input type="number" step="any" min="-180" max="180"
                               class="form-control @error('longitude') is-invalid @enderror"
                               id="longitude" name="longitude" value="{{ old('longitude', $restaurant->longitude) }}"
                               placeholder="10.1815">
                        @error('longitude')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <p class="form-text mb-0">Requis pour attribuer automatiquement un livreur disponible à proximité. Les coordonnées restent privées.</p>
                </div>

                <div class="mb-3 mt-3">
                    <label class="form-label" for="cuisine">Cuisine <span class="text-muted fw-normal">(virgules pour plusieurs)</span></label>
                    <input type="text" class="form-control @error('cuisine') is-invalid @enderror"
                           id="cuisine" name="cuisine" value="{{ old('cuisine', $restaurant->cuisine) }}"
                           maxlength="120" placeholder="Pizza, Italien">
                    @error('cuisine')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror"
                              id="description" name="description" rows="3" maxlength="2000"
                              placeholder="Ce qui rend ce restaurant unique…">{{ old('description', $restaurant->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="address">Adresse</label>
                        <input type="text" class="form-control @error('address') is-invalid @enderror"
                               id="address" name="address" value="{{ old('address', $restaurant->address) }}"
                               maxlength="190" placeholder="Route de la Marsa, Lac 2">
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label" for="phone">Téléphone</label>
                        <input type="text" class="form-control @error('phone') is-invalid @enderror"
                               id="phone" name="phone" value="{{ old('phone', $restaurant->phone) }}"
                               maxlength="40" placeholder="71 000 00 00">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label" for="email">E-mail</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                               id="email" name="email" value="{{ old('email', $restaurant->email) }}"
                               maxlength="190" placeholder="contact@restaurant.tn">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3 mt-0">
                    <div class="col-sm-6">
                        <label class="form-label" for="opening_hours">Horaires</label>
                        <input type="text" class="form-control @error('opening_hours') is-invalid @enderror"
                               id="opening_hours" name="opening_hours"
                               value="{{ old('opening_hours', $restaurant->opening_hours) }}"
                               maxlength="190" placeholder="Tous les jours : 12h00 – 00h00">
                        @error('opening_hours')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label" for="rating">Note (0–5)</label>
                        <input type="number" step="0.1" min="0" max="5"
                               class="form-control @error('rating') is-invalid @enderror"
                               id="rating" name="rating" value="{{ old('rating', $restaurant->rating ?? 4.5) }}">
                        @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label" for="delivery_minutes">Livraison (min)</label>
                        <input type="number" min="5" max="180"
                               class="form-control @error('delivery_minutes') is-invalid @enderror"
                               id="delivery_minutes" name="delivery_minutes"
                               value="{{ old('delivery_minutes', $restaurant->delivery_minutes ?? 30) }}" required>
                        @error('delivery_minutes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3 mt-0">
                    <div class="col-sm-4">
                        <label class="form-label" for="delivery_fee">Frais de livraison (DT)</label>
                        <input type="number" step="0.01" min="0" max="999"
                               class="form-control @error('delivery_fee') is-invalid @enderror"
                               id="delivery_fee" name="delivery_fee"
                               value="{{ old('delivery_fee', $restaurant->delivery_fee ?? 0) }}" required>
                        @error('delivery_fee')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="min_order">Commande min. (DT)</label>
                        <input type="number" step="0.01" min="0" max="9999"
                               class="form-control @error('min_order') is-invalid @enderror"
                               id="min_order" name="min_order"
                               value="{{ old('min_order', $restaurant->min_order ?? 0) }}" required>
                        @error('min_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1"
                           @checked(old('is_featured', $restaurant->is_featured))>
                    <label class="form-check-label" for="is_featured">⭐ Mise en avant sur la marketplace</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="active" id="active" value="1"
                           @checked(old('active', $restaurant->exists ? $restaurant->active : true))>
                    <label class="form-check-label" for="active"><strong>En ligne</strong> — visible des visiteurs</label>
                </div>
            </div>

            {{-- Manager account (the partner's own login) --}}
            <div class="table-admin p-4 mt-3">
                <h5 class="fw-bold mb-1">Compte gérant (espace restaurant)</h5>
                <p class="small text-muted mb-3">
                    C'est ce compte qui ouvre <code>/espace-restaurant</code> pour publier les offres.
                    @if($restaurant->exists)
                        Laissez le mot de passe vide pour ne pas le modifier.
                    @endif
                </p>

                <div class="row g-3">
                    <div class="col-sm-5">
                        <label class="form-label" for="manager_name">Nom du gérant</label>
                        <input type="text" class="form-control @error('manager_name') is-invalid @enderror"
                               id="manager_name" name="manager_name"
                               value="{{ old('manager_name', $managers->first()->name ?? '') }}"
                               maxlength="120" placeholder="Marco Napoli">
                        @error('manager_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label" for="manager_email">E-mail de connexion</label>
                        <input type="email" class="form-control @error('manager_email') is-invalid @enderror"
                               id="manager_email" name="manager_email"
                               value="{{ old('manager_email', $managers->first()->email ?? '') }}"
                               maxlength="190" placeholder="gerant@monrestaurant.tn">
                        @error('manager_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="row g-3 mt-0">
                    <div class="col-sm-5">
                        <label class="form-label" for="manager_password">
                            Mot de passe
                            @if($restaurant->exists)<span class="text-muted fw-normal">(vide = inchangé)</span>@endif
                        </label>
                        <input type="password" class="form-control @error('manager_password') is-invalid @enderror"
                               id="manager_password" name="manager_password"
                               minlength="8" maxlength="80" autocomplete="new-password"
                               placeholder="••••••••">
                        @error('manager_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if($restaurant->exists)
                        <div class="col-sm-7 d-flex align-items-end">
                            <div class="small text-muted">
                                Gérant actuel :
                                @forelse($managers as $manager)
                                    <strong>{{ $manager->name }}</strong> &lt;{{ $manager->email }}&gt;{{ $loop->last ? '' : ', ' }}
                                @empty
                                    aucun
                                @endforelse
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-resto fw-semibold px-4">
                    {{ $restaurant->exists ? '💾 Enregistrer' : '➕ Créer le restaurant' }}
                </button>
                <a href="{{ route('admin.restaurants.index') }}" class="btn btn-ghost">Annuler</a>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="table-admin p-4 mb-3">
            <h6 class="fw-bold mb-3">🏪 Aperçu</h6>
            <div class="card-restaurant">
                <img src="{{ asset($restaurant->cover_path ?: 'images/restaurants/cover-delice-dor.svg') }}"
                     class="card-img-top" alt="Aperçu" style="height:120px;object-fit:cover">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <h6 class="fw-bold mb-0 text-dark" id="preview-name">
                            {{ $restaurant->name ?: 'Nom du restaurant' }}
                        </h6>
                        <span class="text-warning fw-bold small">★ {{ number_format($restaurant->rating ?? 4.5, 1) }}</span>
                    </div>
                    <small class="text-muted d-block mt-1" id="preview-cuisine">
                        {{ $restaurant->cuisine ?: 'Cuisine' }} · {{ $restaurant->city ?? 'Tunis' }}
                    </small>
                    <div class="d-flex gap-2 mt-2">
                        <span class="badge badge-cat">🛵 {{ $restaurant->delivery_minutes ?? 30 }} min</span>
                        <span class="badge badge-cat">🛵 {{ money($restaurant->delivery_fee ?? 0) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-admin p-4">
            <h6 class="fw-bold mb-2">ℹ️ Fonctionnement</h6>
            <ul class="small text-muted ps-3 mb-0">
                <li>Un restaurant <strong>désactivé</strong> disparaît de la marketplace sans supprimer ses données.</li>
                <li>Le gérant gère <strong>uniquement</strong> ses offres et ses commandes.</li>
                <li>Un gérant ne peut jamais accéder à <code>/admin</code>.</li>
                <li>Les images des offres sont téléversées par le gérant lui-même.</li>
            </ul>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const nameInput = document.getElementById('name');
    const cuisineInput = document.getElementById('cuisine');
    nameInput?.addEventListener('input', (e) => {
        document.getElementById('preview-name').textContent = e.target.value || 'Nom du restaurant';
    });
    cuisineInput?.addEventListener('input', (e) => {
        document.getElementById('preview-cuisine').textContent =
            (e.target.value || 'Cuisine') + ' · ' + (document.getElementById('city')?.value || 'Tunis');
    });
</script>
@endpush
@endsection
