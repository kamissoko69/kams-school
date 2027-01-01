@extends('school.layout')

@section('title', 'Contrat #' . $contract->id)
@section('breadcrumb', 'Finances / Détail contrat')

@section('content')

<div class="page-heading">
    <div>
        <h1>Contrat — {{ $contract->student?->first_name }} {{ $contract->student?->last_name }}</h1>
        <p class="subtitle">
            {{ $contract->educationalLevel?->name }} · {{ $contract->academicYear?->name }}
            · Matricule {{ $contract->student?->student_number }}
        </p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.finances.contracts.index', $school->slug) }}" class="btn btn-light">← Retour</a>
        <a href="{{ route('school.finances.payments.create', ['school' => $school->slug, 'student_id' => $contract->student_id]) }}"
           class="btn btn-primary">
            + Enregistrer un paiement
        </a>
    </div>
</div>

@include('school.finances._nav')

<div class="stats">
    <div class="stat">
        <div class="stat-top"><span>Montant total</span><span class="stat-icon">◇</span></div>
        <div class="stat-number">{{ number_format($contract->total_amount, 0, ',', ' ') }} XOF</div>
        <div class="stat-note">Base : {{ number_format($contract->base_amount, 0, ',', ' ') }} XOF</div>
    </div>

    <div class="stat">
        <div class="stat-top"><span>Solde restant</span><span class="stat-icon">!</span></div>
        <div class="stat-number" style="color:{{ $contract->balance > 0 ? '#b42318' : '#15803d' }};">
            {{ number_format($contract->balance, 0, ',', ' ') }} XOF
        </div>
        <div class="stat-note">{{ $contract->is_fully_paid ? 'Contrat soldé' : 'Reste à payer' }}</div>
    </div>

    <div class="stat">
        <div class="stat-top"><span>Tranches</span><span class="stat-icon">◷</span></div>
        <div class="stat-number">{{ $contract->installments->count() }}</div>
        <div class="stat-note">Échéances associées</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Échéancier du contrat</h2>
        <a href="{{ route('school.finances.installments.create', $school->slug) }}" class="btn btn-light">+ Ajouter une tranche</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Date d'échéance</th>
                    <th>Montant dû</th>
                    <th>Payé</th>
                    <th>Solde</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($contract->installments as $installment)
                    <tr>
                        <td>#{{ $installment->installment_number }}</td>
                        <td>{{ $installment->due_date?->format('d/m/Y') }}</td>
                        <td>{{ number_format($installment->amount_due, 0, ',', ' ') }} XOF</td>
                        <td>{{ number_format($installment->amount_paid, 0, ',', ' ') }} XOF</td>
                        <td style="font-weight:700;">{{ number_format($installment->balance, 0, ',', ' ') }} XOF</td>
                        <td><span class="pill">{{ ucfirst($installment->status) }}</span></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6"><div class="empty">Aucune échéance définie pour ce contrat.</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
