@extends('layouts.admin')

@section('title', 'Messages reçus')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <span class="badge bg-danger">{{ $unreadCount }}</span>
        <span class="text-muted small">non lu(s)</span>
    </div>
</div>

<div class="table-admin">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th style="width:30px"></th>
                    <th>Expéditeur</th>
                    <th>Sujet</th>
                    <th>Message</th>
                    <th>Reçu le</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($messages as $message)
                    <tr class="{{ $message->read ? '' : 'table-warning' }}">
                        <td>{{ $message->read ? '' : '🔵' }}</td>
                        <td>
                            <strong>{{ $message->name }}</strong>
                            <div class="small text-muted">
                                <a href="mailto:{{ $message->email }}">{{ $message->email }}</a>
                            </div>
                        </td>
                        <td>{{ $message->subject }}</td>
                        <td class="small text-muted" style="max-width:320px">
                            {{ \Illuminate\Support\Str::limit($message->message, 90) }}
                        </td>
                        <td class="small text-muted">
                            {{ $message->created_at->locale('fr')->format('d/m H:i') }}
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.messages.show', $message) }}" class="btn btn-sm btn-resto">Ouvrir</a>
                            <form method="POST" action="{{ route('admin.messages.destroy', $message) }}"
                                  class="d-inline" onsubmit="return confirm('Supprimer ce message ?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">🗑️</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            ✉️ Aucun message pour le moment.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $messages->links() }}</div>
@endsection
