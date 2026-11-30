<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Connexion — Administration</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100"
      style="background:linear-gradient(135deg,#2b1d16,#7a4a2b)">

<div class="card border-0 shadow-lg" style="width:min(420px, calc(100vw - 32px)); border-radius:18px">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div style="font-size:2.6rem">🍽️</div>
            <h1 class="h4 fw-bold mt-2 mb-1">Espace administration</h1>
            <p class="text-muted small mb-0">
                Accès réservé au personnel autorisé.
                <br>Connexion protégée (5 tentatives max / minute).
            </p>
        </div>

        @if(session('success'))
            <div class="alert alert-success py-2 small">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.attempt') }}" autocomplete="off">
            @csrf

            <div class="mb-3">
                <label class="form-label" for="email">Adresse e-mail</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror"
                       id="email" name="email" value="{{ old('email') }}" required
                       autocomplete="username" placeholder="admin@restaurant.fr">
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
            <a href="{{ route('home') }}" class="text-decoration-none">← Retour au site</a>
        </div>

        <hr class="my-4">
        <div class="small text-muted">
            <strong>Comptes de démonstration :</strong><br>
            Admin — admin@delice-dor.fr / Admin1234<br>
            Employé — staff@delice-dor.fr / Staff1234
        </div>
    </div>
</div>

</body>
</html>
