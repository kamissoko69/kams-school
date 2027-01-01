
@extends('admin.layout')

@section('title', 'Tableau de bord')
@section('heading', 'Vue générale')

@section('content')
    <h1>Bienvenue dans KAMSTECH SCHOOL</h1>
    <p style="color:#64748b">Voici les statistiques générales de votre plateforme.</p>

    <div class="stats">
        <div class="stat">
            <span>Total établissements</span>
            <strong>{{ $totalSchools }}</strong>
        </div>
        <div class="stat">
            <span>Établissements actifs</span>
            <strong>{{ $activeSchools }}</strong>
        </div>
        <div class="stat">
            <span>En attente</span>
            <strong>{{ $pendingSchools }}</strong>
        </div>
        <div class="stat">
            <span>Utilisateurs enregistrés</span>
            <strong>{{ $totalUsers }}</strong>
        </div>
    </div>

    <div class="panel">
        <h2>Derniers établissements</h2>

        <table>
            <thead>
                <tr>
                    <th>Établissement</th>
                    <th>Ville</th>
                    <th>Statut</th>
                    <th>Création</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentSchools as $school)
                    <tr>
                        <td>{{ $school->name }}</td>
                        <td>{{ $school->city ?? 'Non renseignée' }}</td>
                        <td>
                            <span class="status {{ $school->status === 'active' ? 'active-status' : ($school->status === 'pending' ? 'pending-status' : '') }}">
                                {{ ucfirst($school->status) }}
                            </span>
                        </td>
                        <td>{{ $school->created_at->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4">Aucun établissement enregistré pour le moment.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
