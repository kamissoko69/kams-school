@extends('school.layout')

@section('title', 'Finances & paiements')
@section('breadcrumb', 'Finances')

@section('content')

<div class="page-heading">
    <div>
        <h1>Finances & paiements</h1>
        <p class="subtitle">Suivez les encaissements, les contrats de scolarité et les échéances impayées.</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.finances.contracts.create', $school->slug) }}" class="btn btn-light">
            + Nouveau contrat
        </a>
        <a href="{{ route('school.finances.payments.create', $school->slug) }}" class="btn btn-primary">
            + Enregistrer un paiement
        </a>
    </div>
</div>

@include('school.finances._nav')

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>Total encaissé</span>
            <span class="stat-icon">◇</span>
        </div>
        <div class="stat-number">{{ number_format($totalCollected, 0, ',', ' ') }} XOF</div>
        <div class="stat-note">{{ $paymentsCount }} paiement(s) actif(s)</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Impayés totaux</span>
            <span class="stat-icon">!</span>
        </div>
        <div class="stat-number" style="color:#b42318;">{{ number_format($totalOverdue, 0, ',', ' ') }} XOF</div>
        <div class="stat-note">Solde restant sur échéances</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Contrats actifs</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number">{{ $activeContractsCount }}</div>
        <div class="stat-note">Contrats de scolarité en cours</div>
    </div>
</div>

<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">
        <h2>Filtrer la période</h2>

        <form method="GET" action="{{ route('school.finances.index', $school->slug) }}" class="filters">
            <select name="period">
                <option value="all" @selected($period === 'all')>Toute la période</option>
                <option value="month" @selected($period === 'month')>Ce mois</option>
                <option value="quarter" @selected($period === 'quarter')>Ce trimestre</option>
                <option value="year" @selected($period === 'year')>Cette année</option>
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" style="width:155px;">
            <input type="date" name="date_to" value="{{ request('date_to') }}" style="width:155px;">
            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="{{ route('school.finances.index', $school->slug) }}" class="btn btn-light">Réinitialiser</a>
        </form>
    </div>
</div>

<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">
        <h2>Répartition par moyen de paiement</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Moyen</th>
                    <th>Montant total</th>
                    <th>Nombre de paiements</th>
                </tr>
            </thead>
            <tbody>
                @forelse($paymentsByMethod as $row)
                    <tr>
                        <td><strong>{{ \App\Models\Payment::METHODS[$row->method] ?? ucfirst(str_replace('_', ' ', $row->method)) }}</strong></td>
                        <td>{{ number_format($row->total, 0, ',', ' ') }} XOF</td>
                        <td>{{ $row->count }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">
                            <div class="empty">Aucun paiement enregistré sur cette période.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Échéances non soldées</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Échéance n°</th>
                    <th>Date d'échéance</th>
                    <th>Montant dû</th>
                    <th>Solde restant</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                @forelse($overdueInstallments as $installment)
                    <tr>
                        <td><strong>{{ $installment->student?->first_name }} {{ $installment->student?->last_name }}</strong></td>
                        <td>#{{ $installment->installment_number }}</td>
                        <td>{{ $installment->due_date?->format('d/m/Y') }}</td>
                        <td>{{ number_format($installment->amount_due, 0, ',', ' ') }} XOF</td>
                        <td style="font-weight:700;color:#b42318;">{{ number_format($installment->balance, 0, ',', ' ') }} XOF</td>
                        <td>
                            <span class="pill" style="background:#fff1e7;color:#b45309;">
                                {{ ucfirst($installment->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">Aucune échéance impayée pour le moment.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $overdueInstallments->links() }}
    </div>
</div>

@endsection
