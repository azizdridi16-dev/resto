@extends('layouts.admin')

@section('title', "Journal d'audit")

@section('content')
<div class="alert alert-light border small">
    🧾 Journal des actions administratives importantes (§5.5). Les mots de passe et autres secrets
    ne sont jamais enregistrés ici.
</div>

<div class="table-admin">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead>
                <tr>
                    <th>Date & heure</th>
                    <th>Utilisateur</th>
                    <th>Action</th>
                    <th>Entité</th>
                    <th>Détails</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small text-muted text-nowrap">
                            {{ $log->created_at->locale('fr')->format('d/m/Y H:i:s') }}
                        </td>
                        <td class="small">
                            @if($log->user)
                                <strong>{{ $log->user->name }}</strong>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-light text-dark border">{{ $log->action }}</span>
                        </td>
                        <td class="small">
                            {{ $log->entity_type }}
                            @if($log->entity_id)<code>#{{ $log->entity_id }}</code>@endif
                        </td>
                        <td class="small text-muted" style="max-width:340px">
                            {{ \Illuminate\Support\Str::limit($log->details, 100) }}
                        </td>
                        <td class="small text-muted">{{ $log->ip }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-5 text-muted">Aucune action journalisée.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $logs->links() }}</div>
@endsection
