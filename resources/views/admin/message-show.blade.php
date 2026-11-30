@extends('layouts.admin')

@section('title', 'Message')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('admin.messages.index') }}" class="btn btn-ghost btn-sm">← Retour aux messages</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="table-admin p-4">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                <div>
                    <h4 class="fw-bold mb-1">{{ $message->subject }}</h4>
                    <div class="text-muted small">
                        De <strong>{{ $message->name }}</strong>
                        · <a href="mailto:{{ $message->email }}">{{ $message->email }}</a>
                    </div>
                </div>
                <div class="text-muted small text-end">
                    {{ $message->created_at->locale('fr')->translatedFormat('l d F Y à H:i') }}
                </div>
            </div>

            <hr>

            <div style="white-space:pre-line; line-height:1.7">{{ $message->message }}</div>

            <hr>

            <div class="d-flex gap-2">
                <a href="mailto:{{ $message->email }}?subject=Re: {{ urlencode($message->subject) }}"
                   class="btn btn-resto">✉️ Répondre par e-mail</a>
                <form method="POST" action="{{ route('admin.messages.destroy', $message) }}"
                      onsubmit="return confirm('Supprimer ce message ?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger">🗑️ Supprimer</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
