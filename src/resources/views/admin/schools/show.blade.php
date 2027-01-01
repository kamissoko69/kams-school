
@extends('admin.layout')

@section('title', $school->name)
@section('heading', 'Détails de l’établissement')

@section('content')
    <div class="toolbar">
        <div>
            <h1>{{ $school->name }}</h1>
            <p class="muted">{{ $school->city }} — {{ $school->country }}</p>
        </div>

        <a class="btn" href="{{ route('admin.schools.edit', $school) }}">
            Modifier
        </a>
    </div>

    <div class="panel">
        <h2>Informations générales</h2>

        @if($school->logo)
            <p>
                <img src="{{ $school->logo }}" alt="Logo"
                     style="max-width:120px;max-height:100px">
            </p>
        @endif

        <p><strong>Email :</strong> {{ $school->email ?: 'Non renseigné' }}</p>
        <p><strong>Téléphone :</strong> {{ $school->phone ?: 'Non renseigné' }}</p>
        <p><strong>Adresse :</strong> {{ $school->address ?: 'Non renseignée' }}</p>
        <p><strong>Identifiant :</strong> {{ $school->slug }}</p>
        <p><strong>Couleur :</strong> {{ $school->primary_color }}</p>
        <p><strong>Création :</strong> {{ $school->created_at->format('d/m/Y') }}</p>

        <p>
            <strong>Statut :</strong>
            <span class="status {{ $school->status === 'active' ? 'active-status' : ($school->status === 'pending' ? 'pending-status' : 'suspended-status') }}">
                {{ ucfirst($school->status) }}
            </span>
        </p>

        <form method="POST"
              action="{{ route('admin.schools.status', $school) }}"
              style="margin-top:20px">
            @csrf
            @method('PATCH')

            @if($school->status === 'active')
                <button class="btn btn-danger" type="submit">
                    Suspendre cet établissement
                </button>
            @else
                <button class="btn" type="submit">
                    Activer cet établissement
                </button>
            @endif
        </form>
    </div>

    <div class="panel">
        <h2>Abonnement</h2>

        @forelse($school->subscriptions->sortByDesc('created_at') as $subscription)
            <p><strong>Formule :</strong> {{ ucfirst($subscription->plan) }}</p>
            <p><strong>Statut :</strong> {{ ucfirst($subscription->status) }}</p>
            <p><strong>Montant :</strong> {{ number_format((float) $subscription->amount, 0, ',', ' ') }} FCFA</p>
            <p><strong>Cycle :</strong> {{ $subscription->billing_cycle === 'yearly' ? 'Annuel' : 'Mensuel' }}</p>
            <p><strong>Début :</strong> {{ $subscription->starts_at?->format('d/m/Y') ?? '—' }}</p>
            <p><strong>Fin :</strong> {{ $subscription->ends_at?->format('d/m/Y') ?? 'Non définie' }}</p>
            @break
        @empty
            <p>Aucun abonnement enregistré.</p>
        @endforelse
    </div>

    <div class="panel">
        <div class="toolbar">
            <div>
                <h2>Administrateurs et utilisateurs</h2>
                <p class="muted">
                    {{ $school->users->count() }} utilisateur(s) associé(s).
                </p>
            </div>

            <a class="btn"
               href="{{ route('admin.schools.admin.create', $school) }}">
                + Créer un administrateur
            </a>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Accès</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($school->users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', $user->pivot->role)) }}</td>
                            <td>{{ $user->pivot->is_active ? 'Actif' : 'Désactivé' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">Aucun utilisateur pour le moment.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="actions">
        <a class="btn btn-secondary"
           href="{{ route('admin.schools.index') }}">
            Retour à la liste
        </a>
    </div>
@endsection
