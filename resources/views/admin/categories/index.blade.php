@extends('layouts.admin')

@section('title', 'Catégories')

@section('content')
<div class="row g-4">
    <div class="col-lg-4">
        <div class="table-admin p-4">
            <h5 class="fw-bold mb-3">➕ Nouvelle catégorie</h5>
            <form method="POST" action="{{ route('admin.categories.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="cat-name">Nom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                           id="cat-name" name="name" required maxlength="80" placeholder="Entrées">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cat-desc">Description</label>
                    <textarea class="form-control" id="cat-desc" name="description" rows="2"
                              maxlength="500" placeholder="Pour commencer le repas…"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="cat-sort">Ordre d'affichage</label>
                    <input type="number" class="form-control" id="cat-sort" name="sort_order" value="0" min="0">
                    <div class="form-text">Plus le nombre est faible, plus la catégorie apparaît en premier.</div>
                </div>
                <button class="btn btn-resto w-100 fw-semibold">Créer</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="table-admin">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th style="width:60px">Ordre</th>
                            <th>Nom</th>
                            <th>Description</th>
                            <th class="text-center">Produits</th>
                            <th class="text-center">Visible</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($categories as $category)
                            <tr>
                                <td>
                                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="d-flex gap-1">
                                        @csrf @method('PUT')
                                        <label class="visually-hidden" for="sort-{{ $category->id }}">Ordre</label>
                                        <input type="number" name="sort_order" id="sort-{{ $category->id }}"
                                               value="{{ $category->sort_order }}" min="0"
                                               class="form-control form-control-sm" style="width:64px">
                                        <input type="hidden" name="name" value="{{ $category->name }}">
                                        <input type="hidden" name="description" value="{{ $category->description }}">
                                        <button class="btn btn-sm btn-ghost" title="Enregistrer l'ordre">✓</button>
                                    </form>
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="d-flex gap-1">
                                        @csrf @method('PUT')
                                        <label class="visually-hidden" for="name-{{ $category->id }}">Nom</label>
                                        <input type="text" name="name" id="name-{{ $category->id }}"
                                               value="{{ $category->name }}" required maxlength="80"
                                               class="form-control form-control-sm">
                                        <input type="hidden" name="sort_order" value="{{ $category->sort_order }}">
                                        <button class="btn btn-sm btn-ghost" title="Renommer">↻</button>
                                    </form>
                                </td>
                                <td class="small text-muted">{{ \Illuminate\Support\Str::limit($category->description, 50) }}</td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border">{{ $category->products_count }}</span>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('admin.categories.toggle', $category) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm p-0 border-0 bg-transparent" title="Basculer">
                                            <span class="badge {{ $category->active ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $category->active ? 'Oui' : 'Non' }}
                                            </span>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                          class="d-inline"
                                          onsubmit="return confirm('Supprimer la catégorie « {{ $category->name }} » ?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Suppr.</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-4 text-muted">Aucune catégorie.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="alert alert-light border mt-3 small mb-0">
            💡 <strong>Astuce :</strong> l'ordre d'affichage et le nom sont enregistrés directement depuis le tableau.
            Une catégorie sans produit peut être supprimée ; sinon désactivez-la pour la masquer sans perdre les produits.
        </div>
    </div>
</div>
@endsection
