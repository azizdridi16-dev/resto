@extends('layouts.admin')

@section('title', 'Utilisateurs internes')

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <div class="table-admin">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>E-mail</th>
                            <th>Rôle</th>
                            <th class="text-center">Actif</th>
                            <th>Créé le</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-round" style="width:32px;height:32px;font-size:.85rem">
                                            {{ substr($user->name, 0, 1) }}
                                        </div>
                                        <strong>{{ $user->name }}</strong>
                                        @if($user->id === auth()->id())
                                            <span class="badge bg-info">Vous</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="small">{{ $user->email }}</td>
                                <td>
                                    <span class="badge {{ $user->isAdmin() ? 'bg-primary' : ($user->isDriver() ? 'bg-warning text-dark' : 'bg-success') }}">
                                        {{ $user->isAdmin() ? 'Administrateur' : ($user->isDriver() ? 'Livreur' : 'Employé') }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="d-inline">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $user->name }}">
                                        <input type="hidden" name="email" value="{{ $user->email }}">
                                        <input type="hidden" name="role" value="{{ $user->role }}">
                                        <input type="hidden" name="phone" value="{{ $user->phone }}">
                                        <input type="hidden" name="active" value="{{ $user->active ? '0' : '1' }}">
                                        <button class="btn btn-sm p-0 border-0 bg-transparent"
                                                {{ $user->id === auth()->id() ? 'disabled' : '' }}
                                                title="Activer / désactiver">
                                            <span class="badge {{ $user->active ? 'bg-success' : 'bg-secondary' }}">
                                                {{ $user->active ? 'Oui' : 'Non' }}
                                            </span>
                                        </button>
                                    </form>
                                </td>
                                <td class="small text-muted">{{ $user->created_at->locale('fr')->format('d/m/Y') }}</td>
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse"
                                            data-bs-target="#reset-{{ $user->id }}">🔑</button>
                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Supprimer le compte de {{ $user->email }} ?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">🗑️</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                            <tr class="collapse" id="reset-{{ $user->id }}">
                                <td colspan="6" class="bg-light">
                                    <form method="POST" action="{{ route('admin.users.password', $user) }}"
                                          class="d-flex gap-2 align-items-end flex-wrap p-2">
                                        @csrf
                                        <div class="flex-grow-1" style="min-width:220px">
                                            <label class="form-label small" for="pwd-{{ $user->id }}">
                                                Nouveau mot de passe pour {{ $user->email }}
                                            </label>
                                            <input type="password" class="form-control form-control-sm"
                                                   id="pwd-{{ $user->id }}" name="password" required
                                                   minlength="8" autocomplete="new-password"
                                                   placeholder="8+ caractères, lettres et chiffres">
                                        </div>
                                        <button class="btn btn-resto btn-sm">Réinitialiser</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="table-admin p-4 mb-3">
            <h5 class="fw-bold mb-3">➕ Nouveau compte</h5>
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="u-name">Nom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror"
                           id="u-name" name="name" required maxlength="120">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="u-email">E-mail <span class="text-danger">*</span></label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror"
                           id="u-email" name="email" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="u-phone">Téléphone</label>
                    <input type="text" class="form-control" id="u-phone" name="phone">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="u-role">Rôle <span class="text-danger">*</span></label>
                    <select class="form-select" id="u-role" name="role" required>
                        <option value="staff">Employé — commandes et menu</option>
                        <option value="driver">Livreur — livraison des commandes</option>
                        <option value="admin">Administrateur — accès complet</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="u-password">Mot de passe <span class="text-danger">*</span></label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror"
                           id="u-password" name="password" required minlength="8"
                           autocomplete="new-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">8 caractères minimum, lettres + chiffres.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="u-password-confirmation">Confirmation <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="u-password-confirmation"
                           name="password_confirmation" required autocomplete="new-password">
                </div>
                <button class="btn btn-resto w-100 fw-semibold">Créer le compte</button>
            </form>
        </div>

        <div class="alert alert-light border small mb-0">
            <strong>🔑 Règles d'autorisation (§4.1) :</strong>
            <ul class="ps-3 mb-0 mt-1">
                <li>L'<strong>administrateur</strong> gère les comptes, les paramètres et le journal.</li>
                <li>L'<strong>employé</strong> traite les commandes et le menu.</li>
                <li>Le <strong>livreur</strong> est attribué aux commandes prêtes selon sa présence et sa proximité GPS.</li>
                <li>Les mots de passe sont hachés (jamais en clair) et réinitialisables uniquement ici.</li>
            </ul>
        </div>
    </div>
</div>
@endsection
