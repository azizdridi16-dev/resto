<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Espace livreur — Délice d'Or</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body class="admin-body">
<main class="container py-5" style="max-width:460px">
    <div class="table-admin p-4 p-md-5">
        <h1 class="h3 fw-bold mb-2">🛵 Espace livreur</h1>
        <p class="text-muted mb-4">Connectez-vous pour recevoir les livraisons à proximité.</p>
        @include('partials.flash')
        <form method="POST" action="{{ route('driver.login.attempt') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">E-mail</label>
                <input class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                       type="email" value="{{ old('email') }}" required autocomplete="username">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Mot de passe</label>
                <input class="form-control" id="password" name="password" type="password" required
                       autocomplete="current-password">
            </div>
            <button class="btn btn-resto w-100">Se connecter</button>
        </form>
        <a class="d-block mt-3 small" href="{{ route('home') }}">← Retour à la marketplace</a>
    </div>
</main>
</body>
</html>
