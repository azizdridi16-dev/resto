<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Connexion — Espace restaurant</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100"
      style="background:linear-gradient(135deg,#7a3b12,#c9741c)">

<div class="card border-0 shadow-lg" style="width:min(430px, calc(100vw - 32px)); border-radius:18px">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div style="font-size:2.6rem">🏬</div>
            <h1 class="h4 fw-bold mt-2 mb-1">Espace restaurant</h1>
            <p class="text-muted small mb-0">
                Publiez vos offres, suivez vos commandes.
                <br>Connexion protégée (5 tentatives max / minute).
            </p>
        </div>

        @if(session('success'))
            <div class="alert alert-success py-2 small">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('restaurant.login.attempt') }}" autocomplete="off">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="email">Adresse e-mail du restaurant</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror"
                       id="email" name="email" value="{{ old('email') }}" required
                       autocomplete="username" placeholder="gerant@monrestaurant.tn">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="mb-3">
                <label class="form-label" for="password">Mot de passe</label>
                <input type="password" class="form-control @error('password') is-invalid @enderror"
                       id="password" name="password" required autocomplete="current-password"
                       placeholder="••••••••">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                <label class="form-check-label small" for="remember">Rester connecté sur cet appareil</label>
            </div>

            <button type="submit" class="btn btn-resto w-100 py-2 fw-semibold">Se connecter</button>
        </form>

        <div class="text-center mt-4 small">
            <a href="{{ route('marketplace.index') }}" class="text-decoration-none">← Retour à la marketplace</a>
            <span class="text-muted mx-2">·</span>
            <a href="{{ route('admin.login') }}" class="text-decoration-none">Espace plateforme</a>
            <span class="text-muted mx-2">·</span>
            <a href="{{ route('driver.login') }}" class="text-decoration-none">Espace livreur</a>
        </div>

        <hr class="my-4">
        <div class="small text-muted">
            <strong>Comptes de démonstration :</strong><br>
            Pizzeria Napoli — napoli@napoli.tn / Napoli1234<br>
            Chez Fares — fares@chez-fares.tn / Fares1234<br>
            La Calypso — calypso@la-calypso.tn / Calypso1234
        </div>
    </div>
</div>

</body>
</html>
