@extends('school.layout')

@section('title', 'Frais scolaires')
@section('breadcrumb', 'Finances / Tarifs & frais')

@section('content')

<div class="page-heading">
    <div>
        <h1>Tarifs & frais scolaires</h1>
        <p class="subtitle">Configurez les montants de scolarité par niveau et année scolaire.</p>
    </div>

    <a href="{{ route('school.finances.fees.create', $school->slug) }}" class="btn btn-primary">
        + Créer des frais
    </a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Catalogue des tarifs</h2>

        <form method="GET" class="filters">
            <select name="educational_level_id">
                <option value="">Tous les niveaux</option>
                @foreach($levels as $level)
                    <option value="{{ $level->id }}" @selected(request('educational_level_id') == $level->id)>
                        {{ $level->name }}
                    </option>
                @endforeach
            </select>

            <select name="academic_year_id">
                <option value="">Toutes les années</option>
                @foreach($years as $year)
                    <option value="{{ $year->id }}" @selected(request('academic_year_id') == $year->id)>
                        {{ $year->name }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary">Filtrer</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Libellé</th>
                    <th>Niveau</th>
                    <th>Année</th>
                    <th>Montant</th>
                    <th>Fréquence</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($fees as $fee)
                    <tr>
                        <td><strong>{{ $fee->label }}</strong></td>
                        <td>{{ $fee->educationalLevel?->name ?? '—' }}</td>
                        <td>{{ $fee->academicYear?->name ?? '—' }}</td>
                        <td>{{ number_format($fee->base_amount, 0, ',', ' ') }} {{ $fee->currency }}</td>
                        <td>{{ ucfirst($fee->billing_frequency) }}</td>
                        <td>
                            <span class="pill" style="{{ !$fee->is_active ? 'background:#f1f5f9;color:#475569;' : '' }}">
                                {{ $fee->is_active ? 'Actif' : 'Inactif' }}
                            </span>
                        </td>
                        <td>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a href="{{ route('school.finances.fees.show', [$school->slug, $fee->id]) }}" class="btn btn-light">Voir</a>
                                <a href="{{ route('school.finances.fees.edit', [$school->slug, $fee->id]) }}" class="btn btn-light">Modifier</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7"><div class="empty">Aucun frais configuré pour le moment.</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $fees->links() }}
    </div>
</div>

@endsection
