@extends('school.layout')

@section('title', 'Factures')
@section('breadcrumb', 'Finances / Factures')

@section('content')

<div class="page-heading">
    <div>
        <h1>Factures</h1>
        <p class="subtitle">Émettez et suivez les factures de scolarité par élève.</p>
    </div>

    <a href="{{ route('school.finances.invoices.create', $school->slug) }}" class="btn btn-primary">
        + Nouvelle facture
    </a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Liste des factures</h2>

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
                <option value="draft" @selected(request('status') === 'draft')>Brouillon</option>
                <option value="sent" @selected(request('status') === 'sent')>Envoyée</option>
                <option value="paid" @selected(request('status') === 'paid')>Payée</option>
                <option value="partially_paid" @selected(request('status') === 'partially_paid')>Partiellement payée</option>
                <option value="overdue" @selected(request('status') === 'overdue')>En retard</option>
            </select>

            <button type="submit" class="btn btn-primary">Filtrer</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Numéro</th>
                    <th>Élève</th>
                    <th>Émission</th>
                    <th>Échéance</th>
                    <th>Total</th>
                    <th>Payé</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td><strong>{{ $invoice->invoice_number }}</strong></td>
                        <td>{{ $invoice->student?->first_name }} {{ $invoice->student?->last_name }}</td>
                        <td>{{ $invoice->issue_date?->format('d/m/Y') }}</td>
                        <td>{{ $invoice->due_date?->format('d/m/Y') }}</td>
                        <td>{{ number_format($invoice->total_amount, 0, ',', ' ') }} XOF</td>
                        <td>{{ number_format($invoice->amount_paid, 0, ',', ' ') }} XOF</td>
                        <td><span class="pill">{{ ucfirst(str_replace('_', ' ', $invoice->status)) }}</span></td>
                        <td>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a href="{{ route('school.finances.invoices.show', [$school->slug, $invoice->id]) }}" class="btn btn-light">Voir</a>
                                <form method="POST"
                                      action="{{ route('school.finances.invoices.destroy', [$school->slug, $invoice->id]) }}"
                                      onsubmit="return confirm('Supprimer cette facture ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-light" style="color:#dc2626;">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8"><div class="empty">Aucune facture trouvée.</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $invoices->links() }}
    </div>
</div>

@endsection
