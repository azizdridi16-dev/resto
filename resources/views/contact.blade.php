@extends('layouts.app')

@section('title', 'Contact')

@section('content')
<section class="section">
    <div class="container">
        <div class="section-title center">
            <div class="eyebrow">F-05 · Contact</div>
            <h1 class="fw-bold">✍️ Écrivez-nous</h1>
            <p class="text-muted mb-0">Une question, une demande particulière ? Nous répondons rapidement.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card-soft p-4 mb-4">
                    <h5 class="fw-bold mb-3">Coordonnées</h5>

                    <div class="d-flex gap-3 mb-3">
                        <div class="icon" style="margin-bottom:0">📍</div>
                        <div>
                            <strong>Adresse</strong>
                            <div class="small text-muted">{{ \App\Models\BusinessSetting::get('address') }}</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3 mb-3">
                        <div class="icon" style="margin-bottom:0">📞</div>
                        <div>
                            <strong>Téléphone</strong>
                            <div class="small text-muted">{{ \App\Models\BusinessSetting::get('phone') }}</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3 mb-3">
                        <div class="icon" style="margin-bottom:0">✉️</div>
                        <div>
                            <strong>E-mail</strong>
                            <div class="small text-muted">{{ \App\Models\BusinessSetting::get('email') }}</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3">
                        <div class="icon" style="margin-bottom:0">🕐</div>
                        <div>
                            <strong>Horaires</strong>
                            <div class="small text-muted" style="white-space:pre-line">{{ \App\Models\BusinessSetting::get('opening_hours') }}</div>
                        </div>
                    </div>
                </div>

                <div class="card-soft p-4">
                    <h6 class="fw-bold mb-2">🤖 Besoin d'une recommandation ?</h6>
                    <p class="small text-muted mb-2">
                        Notre assistant (en bas à droite) vous suggère le plat idéal selon vos envies,
                        votre budget et vos préférences alimentaires.
                    </p>
                    <button type="button" class="btn btn-resto btn-sm"
                            onclick="document.getElementById('chatbot-toggle')?.click()">
                        Ouvrir l'assistant
                    </button>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card-soft p-4">
                    <h5 class="fw-bold mb-3">Formulaire de contact</h5>

                    <form method="POST" action="{{ route('contact.store') }}" novalidate>
                        @csrf

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" for="name">Votre nom <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                       id="name" name="name" value="{{ old('name') }}" required maxlength="120"
                                       autocomplete="name">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="email">Votre e-mail <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                       id="email" name="email" value="{{ old('email') }}" required
                                       autocomplete="email">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="subject">Sujet <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('subject') is-invalid @enderror"
                                       id="subject" name="subject" value="{{ old('subject') }}" required maxlength="190"
                                       placeholder="Question sur une commande, événement privé…">
                                @error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="message">Message <span class="text-danger">*</span></label>
                                <textarea class="form-control @error('message') is-invalid @enderror"
                                          id="message" name="message" rows="6" required maxlength="3000"
                                          placeholder="Écrivez votre message ici (10 caractères minimum)…">{{ old('message') }}</textarea>
                                @error('message')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-resto px-5 fw-semibold">📤 Envoyer le message</button>
                                <span class="small text-muted ms-2">Les champs marqués * sont obligatoires.</span>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
