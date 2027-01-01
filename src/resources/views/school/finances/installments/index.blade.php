@extends('school.layout')

@section('title', 'Échéanciers de paiement')
@section('breadcrumb', 'Finances / Échéanciers')

@section('content')

<div class="page-heading">
    <div>
        <h1>Échéanciers de paiement</h1>
        <p class="subtitle">Suivez les tranches dues par élève et leur avancement.</p>
    </div>

    <a href="{{ route('school.finances.installments.create', $school->slug) }}" class="btn btn-primary">
        + Nouvelle échéance
    </a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Liste des échéances</h2>

        <form method="GET" class="filters">
            <select name="student_id">
                <option value="">Tous les élèves</option>
                @foreach($students as $student)
                    <option value="{{ $student->id }}" @selected(request('student_id') == $student->id)>
                        {{ $student->first_name }} {{ $student->last_name }}
                    </option>
                @endforeach
            </select>

            <select name="status">
                <option value="">Tous les statuts</option>
                <option value="pending" @selected(request('status') === 'pending')>En attente</option>
                <option value="partial" @selected(request('status') === 'partial')>Partiel</option>
                <option value="paid" @selected(request('status') === 'paid')>Payé</option>
                <option value="overdue" @selected(request('status') === 'overdue')>Impayé</option>
            </select>

            <button type="submit" class="btn btn-primary">Filtrer</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Contrat</th>
                    <th>Échéance</th>
                    <th>Date limite</th>
                    <th>Montant dû</th>
                    <th>Payé</th>
                    <th>Solde</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($installments as $installment)
                    <tr>
                        <td><strong>{{ $installment->student?->first_name }} {{ $installment->student?->last_name }}</strong></td>
                        <td>#{{ $installment->student_fee_contract_id }}</td>
                        <td>Tranche {{ $installment->installment_number }}</td>
                        <td>{{ $installment->due_date?->format('d/m/Y') }}</td>
                        <td>{{ number_format($installment->amount_due, 0, ',', ' ') }} XOF</td>
                        <td>{{ number_format($installment->amount_paid, 0, ',', ' ') }} XOF</td>
                        <td style="font-weight:700;color:{{ $installment->balance > 0 ? '#b42318' : '#15803d' }};">
                            {{ number_format($installment->balance, 0, ',', ' ') }} XOF
                        </td>
                        <td><span class="pill">{{ ucfirst($installment->status) }}</span></td>
                        <td>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a href="{{ route('school.finances.installments.edit', [$school->slug, $installment->id]) }}" class="btn btn-light">Modifier</a>
                                <form method="POST"
                                      action="{{ route('school.finances.installments.destroy', [$school->slug, $installment->id]) }}"
                                      onsubmit="return confirm('Supprimer cette échéance ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-light" style="color:#dc2626;">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9"><div class="empty">Aucune échéance trouvée.</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $installments->links() }}
    </div>
</div>

@endsection
