@extends('layouts.admin')

@section('title', 'Paramètres & zones de livraison')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="table-admin p-4 mb-3">
                <h5 class="fw-bold mb-3">🏪 Identité & contact</h5>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="restaurant_name">Nom du restaurant <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('restaurant_name') is-invalid @enderror"
                               id="restaurant_name" name="restaurant_name"
                               value="{{ old('restaurant_name', $settings['restaurant_name']) }}" required>
                        @error('restaurant_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="tagline">Slogan</label>
                        <input type="text" class="form-control" id="tagline" name="tagline"
                               value="{{ old('tagline', $settings['tagline']) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="address">Adresse</label>
                        <input type="text" class="form-control" id="address" name="address"
                               value="{{ old('address', $settings['address']) }}">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="phone">Téléphone</label>
                        <input type="text" class="form-control" id="phone" name="phone"
                               value="{{ old('phone', $settings['phone']) }}">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="email">E-mail</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                               id="email" name="email" value="{{ old('email', $settings['email']) }}">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="social_facebook">URL Facebook</label>
                        <input type="url" class="form-control @error('social_facebook') is-invalid @enderror"
                               id="social_facebook" name="social_facebook"
                               value="{{ old('social_facebook', $settings['social_facebook']) }}">
                        @error('social_facebook')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="social_instagram">URL Instagram</label>
                        <input type="url" class="form-control @error('social_instagram') is-invalid @enderror"
                               id="social_instagram" name="social_instagram"
                               value="{{ old('social_instagram', $settings['social_instagram']) }}">
                        @error('social_instagram')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="table-admin p-4 mb-3">
                <h5 class="fw-bold mb-3">🕐 Horaires d'ouverture</h5>

                <label class="form-label" for="opening_hours">Affichage public</label>
                <textarea class="form-control mb-3" id="opening_hours" name="opening_hours" rows="3">{{ old('opening_hours', $settings['opening_hours']) }}</textarea>

                <label class="form-label" for="opening_json">
                    Créneaux (JSON — alimente les formulaires et l'assistant)
                </label>
                <textarea class="form-control @error('opening_json') is-invalid @enderror mono"
                          id="opening_json" name="opening_json" rows="5"
                          style="font-family:Consolas,monospace;font-size:.82rem"
                          placeholder='{"mon":["12:00-14:30","19:00-23:00"], ...}'>{{ old('opening_json', $settings['opening_json']) }}</textarea>
                @error('opening_json')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">
                    Clés : mon, tue, wed, thu, fri, sat, sun — format <code>HH:MM-HH:MM</code>.
                </div>
            </div>

            <div class="table-admin p-4">
                <h5 class="fw-bold mb-3">🤖 Assistant de recommandation</h5>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="chatbot_enabled" id="chatbot_enabled"
                           value="1" @checked(old('chatbot_enabled', $settings['chatbot_enabled']) === '1')>
                    <label class="form-check-label" for="chatbot_enabled">Activer le chatbot sur le site public</label>
                </div>

                <label class="form-label" for="chatbot_welcome">Message d'accueil</label>
                <textarea class="form-control" id="chatbot_welcome" name="chatbot_welcome" rows="3"
                          maxlength="1000">{{ old('chatbot_welcome', $settings['chatbot_welcome']) }}</textarea>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="table-admin p-4 mb-3">
                <h5 class="fw-bold mb-3">📦 Modes de réception</h5>

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="pickup_enabled" id="pickup_enabled"
                           value="1" @checked(old('pickup_enabled', $settings['pickup_enabled']) === '1')>
                    <label class="form-check-label" for="pickup_enabled">🥡 Retrait sur place</label>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="delivery_enabled" id="delivery_enabled"
                           value="1" @checked(old('delivery_enabled', $settings['delivery_enabled']) === '1')>
                    <label class="form-check-label" for="delivery_enabled">🚚 Livraison</label>
                </div>

                <label class="form-label" for="delivery_radius">Rayon de livraison (km)</label>
                <input type="number" step="0.5" min="0" max="200" class="form-control mb-3"
                       id="delivery_radius" name="delivery_radius"
                       value="{{ old('delivery_radius', $settings['delivery_radius']) }}">
            </div>

            <div class="table-admin p-4 mb-3">
                <h5 class="fw-bold mb-3">📝 Pied de page</h5>
                <textarea class="form-control" name="footer_note" rows="2" maxlength="255">{{ old('footer_note', $settings['footer_note']) }}</textarea>
            </div>

            <button type="submit" class="btn btn-resto w-100 fw-semibold py-2">💾 Enregistrer les paramètres</button>
        </div>
    </div>
</form>

{{-- Delivery zones --}}
<div class="table-admin p-4 mt-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="fw-bold mb-0">🚚 Zones de livraison</h5>
        <button class="btn btn-resto btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#zoneForm">
            ➕ Ajouter une zone
        </button>
    </div>

    <div class="collapse mb-3" id="zoneForm">
        <form method="POST" action="{{ route('admin.zones.store') }}" class="row g-2 align-items-end p-3 border rounded-3">
            @csrf
            <div class="col-md-3">
                <label class="form-label" for="zone-name">Nom <span class="text-danger">*</span></label>
                <input type="text" class="form-control @error('name') is-invalid @enderror"
                       id="zone-name" name="name" required placeholder="Centre-ville">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="zone-desc">Description</label>
                <input type="text" class="form-control" id="zone-desc" name="description" placeholder="0–3 km">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="zone-fee">Frais (DT) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" class="form-control @error('fee') is-invalid @enderror"
                       id="zone-fee" name="fee" value="0" required>
                @error('fee')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-2">
                <label class="form-label" for="zone-min">Min. commande (DT)</label>
                <input type="number" step="0.01" min="0" class="form-control" id="zone-min" name="min_order" value="0">
            </div>
            <div class="col-md-2">
                <button class="btn btn-resto w-100">Créer</button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Description</th>
                    <th class="text-end">Frais</th>
                    <th class="text-end">Minimum</th>
                    <th class="text-center">Active</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse(\App\Models\DeliveryZone::orderBy('name')->get() as $zone)
                    <tr>
                        <td><input type="text" value="{{ $zone->name }}" class="form-control form-control-sm zone-name" data-zone="{{ $zone->id }}" disabled></td>
                        <td><input type="text" value="{{ $zone->description }}" class="form-control form-control-sm zone-desc" data-zone="{{ $zone->id }}" disabled></td>
                        <td><input type="number" step="0.01" value="{{ $zone->fee }}" class="form-control form-control-sm text-end zone-fee" data-zone="{{ $zone->id }}" disabled></td>
                        <td><input type="number" step="0.01" value="{{ $zone->min_order }}" class="form-control form-control-sm text-end zone-min" data-zone="{{ $zone->id }}" disabled></td>
                        <td class="text-center">
                            <form method="POST" action="{{ route('admin.zones.toggle', $zone) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-sm p-0 border-0 bg-transparent">
                                    <span class="badge {{ $zone->active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $zone->active ? 'Oui' : 'Non' }}
                                    </span>
                                </button>
                            </form>
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-ghost zone-edit" data-zone="{{ $zone->id }}">✏️</button>
                            <button type="submit" form="zone-form-{{ $zone->id }}" class="btn btn-sm btn-resto d-none zone-save" data-zone="{{ $zone->id }}">💾</button>
                            <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" class="d-inline"
                                  onsubmit="return confirm('Supprimer la zone « {{ $zone->name }} » ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">🗑️</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4 text-muted">
                        Aucune zone — la livraison n'est pas proposée pour l'instant.
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Update forms live outside the table (valid HTML) and are filled by JS --}}
    @foreach(\App\Models\DeliveryZone::orderBy('name')->get() as $zone)
        <form id="zone-form-{{ $zone->id }}" method="POST" action="{{ route('admin.zones.update', $zone) }}" class="d-none">
            @csrf @method('PUT')
            <input type="text" name="name" value="{{ $zone->name }}" class="zone-f-name" data-zone="{{ $zone->id }}">
            <input type="text" name="description" value="{{ $zone->description }}" class="zone-f-desc" data-zone="{{ $zone->id }}">
            <input type="number" step="0.01" name="fee" value="{{ $zone->fee }}" class="zone-f-fee" data-zone="{{ $zone->id }}">
            <input type="number" step="0.01" name="min_order" value="{{ $zone->min_order }}" class="zone-f-min" data-zone="{{ $zone->id }}">
        </form>
    @endforeach
</div>

@push('scripts')
<script>
    // Inline zone editing: unlock inputs on ✏️, sync to hidden form on 💾
    document.querySelectorAll('.zone-edit').forEach((btn) => {
        btn.addEventListener('click', () => {
            const zone = btn.dataset.zone;
            document.querySelectorAll(`[data-zone="${zone}"]`).forEach((el) => {
                if (el.classList.contains('zone-name') || el.classList.contains('zone-desc') ||
                    el.classList.contains('zone-fee') || el.classList.contains('zone-min')) {
                    el.disabled = false;
                    el.classList.remove('zone-edit-locked');
                }
            });
            document.querySelector(`.zone-save[data-zone="${zone}"]`)?.classList.remove('d-none');
            btn.classList.add('d-none');
        });
    });

    document.querySelectorAll('.zone-save').forEach((btn) => {
        btn.addEventListener('click', () => {
            const zone = btn.dataset.zone;
            const map = { 'zone-name': 'zone-f-name', 'zone-desc': 'zone-f-desc', 'zone-fee': 'zone-f-fee', 'zone-min': 'zone-f-min' };
            Object.entries(map).forEach(([visible, hidden]) => {
                const src = document.querySelector(`.${visible}[data-zone="${zone}"]`);
                const dst = document.querySelector(`.${hidden}[data-zone="${zone}"]`);
                if (src && dst) dst.value = src.value;
            });
        });
    });
</script>
@endpush
@endsection
