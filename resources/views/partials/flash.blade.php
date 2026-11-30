{{-- Flash messages: success / error / warnings, with roles for screen readers. --}}

@if(session('success'))
    <div class="container mt-3">
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            ✅ {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    </div>
@endif

@if(session('error'))
    <div class="container mt-3">
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            ⛔ {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    </div>
@endif

@if(session('warnings') && count((array) session('warnings')))
    <div class="container mt-3">
        @foreach((array) session('warnings') as $warning)
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                ⚠️ {{ $warning }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endforeach
    </div>
@endif

@if($errors->has('cart'))
    <div class="container mt-3">
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            ⛔ {{ $errors->first('cart') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    </div>
@endif
