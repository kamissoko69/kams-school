@extends('school.layout')

@section('title', 'Contrats élèves')
@section('breadcrumb', 'Finances / Contrats')

@section('content')

<div class="page-heading">
    <div>
        <h1>Contrats de scolarité</h1>
        <p class="subtitle">Associez un tarif annuel à chaque élève avec remises éventuelles et échéancier.</p>
    </div>

    <a href="{{ route('school.finances.contracts.create', $school->slug) }}" class="btn btn-primary">
        + Nouveau contrat
    </a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Liste des contrats</h2>

        <form method="GET" class="filters">
            <select name="academic_year_id">
                <option value="">Toutes les années</option>
                @foreach($years as $year)
                    <option value="{{ $year->id }}" @selected(request('academic_year_id') == $year->id)>
                        {{ $year->name }}
                    </option>
                @endforeach
            </select>
            <select name="status">
                <option value="">Tous les statuts</option>
                <option value="active" @selected(request('status') === 'active')>Actif</option>
                <option value="completed" @selected(request('status') === 'completed')>Soldé</option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>Annulé</option>
            </select>
            <button type="submit" class="btn btn-primary">Filtrer</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Niveau / Année</th>
                    <th>Total dû</th>
                    <th>Solde restant</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contracts as $contract)
                    <tr>
                        <td>
                            <strong>{{ $contract->student?->first_name }} {{ $contract->student?->last_name }}</strong>
                            <div class="muted">{{ $contract->student?->student_number }}</div>
                        </td>
                        <td>
                            {{ $contract->educationalLevel?->name ?? '—' }}
                            <div class="muted">{{ $contract->academicYear?->name ?? '—' }}</div>
                        </td>
                        <td>{{ number_format($contract->total_amount, 0, ',', ' ') }} XOF</td>
                        <td style="font-weight:700;color:{{ $contract->balance > 0 ? '#b42318' : '#15803d' }};">
                            {{ number_format($contract->balance, 0, ',', ' ') }} XOF
                        </td>
                        <td><span class="pill">{{ ucfirst($contract->status) }}</span></td>
                        <td>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a href="{{ route('school.finances.contracts.show', [$school->slug, $contract->id]) }}" class="btn btn-light">Voir</a>
                                <form method="POST"
                                      action="{{ route('school.finances.contracts.destroy', [$school->slug, $contract->id]) }}"
                                      onsubmit="return confirm('Supprimer ce contrat ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-light" style="color:#dc2626;">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">Aucun contrat financier enregistré.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $contracts->links() }}
    </div>
</div>

@endsection
