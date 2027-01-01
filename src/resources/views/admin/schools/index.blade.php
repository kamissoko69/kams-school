@extends('admin.layout')

@section('title', 'Établissements')
@section('heading', 'Gestion des établissements')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Établissements</h1>
            <p class="muted">Gérez les écoles inscrites sur KAMSTECH SCHOOL.</p>
        </div>
        <a class="btn" href="{{ route('admin.schools.create') }}">+ Ajouter une école</a>
    </div>

    <div class="panel">
        <form class="toolbar" method="GET" action="{{ route('admin.schools.index') }}">
            <input type="text" name="search" placeholder="Nom, email ou ville..." value="{{ request('search') }}">
            <select name="status">
                <option value="">Tous les statuts</option>
                <option value="active" @selected(request('status') === 'active')>Actifs</option>
                <option value="pending" @selected(request('status') === 'pending')>En attente</option>
                <option value="suspended" @selected(request('status') === 'suspended')>Suspendus</option>
            </select>
            <button class="btn" type="submit">Rechercher</button>
            <a class="btn btn-secondary" href="{{ route('admin.schools.index') }}">Réinitialiser</a>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Établissement</th>
                        <th>Ville</th>
                        <th>Contact</th>
                        <th>Abonnement</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($schools as $school)
                        @php($subscription = $school->subscriptions->sortByDesc('created_at')->first())
                        <tr>
                            <td>
                                <strong>{{ $school->name }}</strong><br>
                                <small class="muted">{{ $school->slug }}</small>
                            </td>
                            <td>{{ $school->city ?: '—' }}</td>
                            <td>{{ $school->email ?: $school->phone ?: '—' }}</td>
                            <td>{{ $subscription ? ucfirst($subscription->plan) : 'Aucun' }}</td>
                            <td>
                                <span class="status {{ $school->status === 'active' ? 'active-status' : ($school->status === 'pending' ? 'pending-status' : 'suspended-status') }}">
                                    {{ $school->status === 'active' ? 'Actif' : ($school->status === 'pending' ? 'En attente' : 'Suspendu') }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.schools.show', $school) }}">Voir</a> |
                                <a href="{{ route('admin.schools.edit', $school) }}">Modifier</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6">Aucun établissement trouvé.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:20px">
            {{ $schools->links() }}
        </div>
    </div>
@endsection