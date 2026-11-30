@extends('layouts.restaurant')

@section('title', $product->exists ? 'Modifier l\'offre' : 'Nouvelle offre')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <form method="POST"
              action="{{ $product->exists ? route('restaurant.products.update', $product) : route('restaurant.products.store') }}"
              enctype="multipart/form-data" novalidate>
            @csrf
            @if($product->exists) @method('PUT') @endif

            <div class="table-admin p-4">
                <h5 class="fw-bold mb-1">Informations de l'offre</h5>
                <p class="small text-muted mb-3">Publiée par <strong>{{ $restaurant->name }}</strong> sur la marketplace.</p>

                <div class="mb-3">
                    <label class="form-label" for="name">Nom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                           id="name" name="name" value="{{ old('name', $product->name) }}"
                           required maxlength="120" placeholder="Pizza Margherita">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="category_id">Catégorie <span class="text-danger">*</span></label>
                    <select class="form-select @error('category_id') is-invalid @enderror"
                            id="category_id" name="category_id" required>
                        <option value="">— Choisir —</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}"
                                {{ (int) old('category_id', $product->category_id) === $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control @error('description') is-invalid @enderror"
                              id="description" name="description" rows="3" maxlength="2000"
                              placeholder="Ingrédients, origine, conseil du chef…">{{ old('description', $product->description) }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row g-3">
                    <div class="col-sm-4">
                        <label class="form-label" for="price">Prix (DT) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" max="9999"
                               class="form-control @error('price') is-invalid @enderror"
                               id="price" name="price" value="{{ old('price', $product->price) }}" required>
                        @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="rating">Note (0–5)</label>
                        <input type="number" step="0.1" min="0" max="5"
                               class="form-control @error('rating') is-invalid @enderror"
                               id="rating" name="rating" value="{{ old('rating', $product->rating ?? 4.5) }}">
                        @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="image">Photo <span class="text-muted fw-normal">(JPG/PNG ≤ 4 Mo)</span></label>
                        <input type="file" class="form-control @error('image') is-invalid @enderror"
                               id="image" name="image" accept="image/*">
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-check mt-3">
                    <input class="form-check-input" type="checkbox" name="available" id="available" value="1"
                           @checked(old('available', $product->exists ? $product->available : true))>
                    <label class="form-check-label" for="available"><strong>En ligne</strong> — visible et commandable</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" value="1"
                           @checked(old('is_featured', $product->is_featured))>
                    <label class="form-check-label" for="is_featured">⭐ Mise en avant sur ma page</label>
                </div>

                <div class="mt-4">
                    <label class="form-label d-block">Tags (utilisés par l'assistant de recommandation)</label>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach([
                            'vegetarian' => '🥬 Végétarien',
                            'vegan' => '🌱 Végétalien',
                            'spicy' => '🌶️ Piquant',
                            'gluten_free' => '🌾 Sans gluten',
                            'meat' => '🥩 Viande',
                            'fish' => '🐟 Poisson',
                            'seafood' => '🦐 Fruits de mer',
                            'healthy' => '🥗 Léger / sain',
                            'sweet' => '🍰 Sucré',
                            'kids' => '🧒 Enfants',
                            'fast' => '⚡ Rapide',
                            'signature' => '👑 Signature',
                        ] as $tagKey => $tagLabel)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="tags[]"
                                       id="tag-{{ $tagKey }}" value="{{ $tagKey }}"
                                       @checked(in_array($tagKey, old('tags', $product->tags ?? [])))>
                                <label class="form-check-label small" for="tag-{{ $tagKey }}">{{ $tagLabel }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-resto fw-semibold px-4">
                    {{ $product->exists ? '💾 Enregistrer' : '➕ Publier l\'offre' }}
                </button>
                <a href="{{ route('restaurant.products.index') }}" class="btn btn-ghost">Annuler</a>
            </div>
        </form>
    </div>

    <div class="col-lg-4">
        <div class="table-admin p-4 mb-3">
            <h6 class="fw-bold mb-3">Aperçu</h6>
            <div class="card-product">
                <img id="preview-img" src="{{ asset($product->image_path ?: 'images/prod-margherita.svg') }}"
                     class="card-img-top" alt="Aperçu" style="height:150px;object-fit:cover">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h6 class="fw-bold mb-1" id="preview-name">{{ $product->name ?: 'Nom de l\'offre' }}</h6>
                        <strong class="text-danger" id="preview-price">
                            {{ $product->price ? money($product->price) : '0,000 DT' }}
                        </strong>
                    </div>
                    <small class="text-muted" id="preview-desc">
                        {{ \Illuminate\Support\Str::limit($product->description ?? 'La description apparaîtra ici.', 80) }}
                    </small>
                </div>
            </div>
        </div>

        <div class="table-admin p-4">
            <h6 class="fw-bold mb-2">ℹ️ À savoir</h6>
            <ul class="small text-muted ps-3 mb-0">
                <li>Une offre <strong>hors ligne</strong> reste visible de vous mais pas des clients.</li>
                <li>Ajoutez une <strong>photo</strong> : les offres avec image vendent bien plus.</li>
                <li>Les <strong>tags</strong> alimentent les suggestions de l'assistant.</li>
            </ul>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Live preview (progressive enhancement)
    const nameInput = document.getElementById('name');
    const priceInput = document.getElementById('price');
    const descInput = document.getElementById('description');
    const imageInput = document.getElementById('image');

    nameInput?.addEventListener('input', (e) => {
        document.getElementById('preview-name').textContent = e.target.value || 'Nom de l\'offre';
    });
    priceInput?.addEventListener('input', (e) => {
        const v = parseFloat(e.target.value || 0);
        document.getElementById('preview-price').textContent = v.toFixed(3).replace('.', ',') + ' DT';
    });
    descInput?.addEventListener('input', (e) => {
        document.getElementById('preview-desc').textContent = e.target.value?.slice(0, 80) || 'La description apparaîtra ici.';
    });
    imageInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (file) document.getElementById('preview-img').src = URL.createObjectURL(file);
    });
</script>
@endpush
@endsection
