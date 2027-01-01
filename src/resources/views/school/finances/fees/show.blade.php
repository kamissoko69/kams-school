@extends('school.layout')

@section('title', 'Détail des frais - ' . $fee->label)
@section('breadcrumb', 'Finances / Tarifs / Détail')

@section('content')

<div class="page-heading">
    <div>
        <h1>{{ $fee->label }}</h1>
        <p class="subtitle">{{ $fee->educationalLevel?->name }} · {{ $fee->academicYear?->name }}</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.finances.fees.index', $school->slug) }}" class="btn btn-light">← Retour</a>
        <a href="{{ route('school.finances.fees.edit', [$school->slug, $fee->id]) }}" class="btn btn-primary">Modifier</a>
    </div>
</div>

@include('school.finances._nav')

<div class="stats">
    <div class="stat">
        <div class="stat-top"><span>Montant de base</span><span class="stat-icon">◇</span></div>
        <div class="stat-number">{{ number_format($fee->base_amount, 0, ',', ' ') }} {{ $fee->currency }}</div>
        <div class="stat-note">Fréquence : {{ ucfirst($fee->billing_frequency) }}</div>
    </div>

    <div class="stat">
        <div class="stat-top"><span>Statut</span><span class="stat-icon">✓</span></div>
        <div class="stat-number" style="font-size:22px;">{{ $fee->is_active ? 'Actif' : 'Inactif' }}</div>
        <div class="stat-note">Créé le {{ $fee->created_at?->format('d/m/Y') }}</div>
    </div>

    <div class="stat">
        <div class="stat-top"><span>Contrats associés</span><span class="stat-icon">♙</span></div>
        <div class="stat-number">{{ $contracts->total() }}</div>
        <div class="stat-note">Élèves inscrits sur ce niveau</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Contrats liés à ce niveau et cette année</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Matricule</th>
                    <th>Montant total</th>
                    <th>Solde restant</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contracts as $contract)
                    <tr>
                        <td><strong>{{ $contract->student?->first_name }} {{ $contract->student?->last_name }}</strong></td>
                        <td>{{ $contract->student?->student_number }}</td>
                        <td>{{ number_format($contract->total_amount, 0, ',', ' ') }} XOF</td>
                        <td style="font-weight:700;color:{{ $contract->balance > 0 ? '#b42318' : '#15803d' }};">
                            {{ number_format($contract->balance, 0, ',', ' ') }} XOF
                        </td>
                        <td>
                            <a href="{{ route('school.finances.contracts.show', [$school->slug, $contract->id]) }}" class="btn btn-light">Voir contrat</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5"><div class="empty">Aucun contrat lié à ces frais.</div></td>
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
