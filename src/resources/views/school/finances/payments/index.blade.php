@extends('school.layout')

@section('title', 'Historique des paiements')
@section('breadcrumb', 'Finances / Paiements')

@section('content')

<div class="page-heading">
    <div>
        <h1>Historique des paiements</h1>
        <p class="subtitle">Consultez les règlements encaissés, modifiez, annulez ou imprimez un reçu.</p>
    </div>

    <a href="{{ route('school.finances.payments.create', $school->slug) }}" class="btn btn-primary">
        + Nouveau paiement
    </a>
</div>

@include('school.finances._nav')

<div class="stats">
    <div class="stat">
        <div class="stat-top"><span>Total filtré</span><span class="stat-icon">◇</span></div>
        <div class="stat-number">{{ number_format($total, 0, ',', ' ') }} XOF</div>
        <div class="stat-note">Paiements non annulés</div>
    </div>

    <div class="stat">
        <div class="stat-top"><span>Nombre sur cette vue</span><span class="stat-icon">✓</span></div>
        <div class="stat-number">{{ $payments->total() }}</div>
        <div class="stat-note">Transactions enregistrées</div>
    </div>

    <div class="stat">
        <div class="stat-top"><span>Devise</span><span class="stat-icon">★</span></div>
        <div class="stat-number" style="font-size:22px;">XOF</div>
        <div class="stat-note">Franc CFA</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Transactions</h2>

        <form method="GET" class="filters">
            <select name="student_id">
                <option value="">Tous les élèves</option>
                @foreach($students as $student)
                    <option value="{{ $student->id }}" @selected(request('student_id') == $student->id)>
                        {{ $student->first_name }} {{ $student->last_name }}
                    </option>
                @endforeach
            </select>

            <select name="method">
                <option value="">Tous les moyens</option>
                @foreach(\App\Models\Payment::METHODS as $key => $label)
                    <option value="{{ $key }}" @selected(request('method') === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <input type="date" name="date_from" value="{{ request('date_from') }}" style="width:150px;">
            <input type="date" name="date_to" value="{{ request('date_to') }}" style="width:150px;">

            <button type="submit" class="btn btn-primary">Filtrer</button>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Élève</th>
                    <th>Montant</th>
                    <th>Moyen</th>
                    <th>Référence</th>
                    <th>Enregistré par</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                    <tr>
                        <td>{{ $payment->payment_date?->format('d/m/Y') }}</td>
                        <td><strong>{{ $payment->student?->first_name }} {{ $payment->student?->last_name }}</strong></td>
                        <td><strong>{{ number_format($payment->amount, 0, ',', ' ') }} XOF</strong></td>
                        <td>{{ $payment->method_label }}</td>
                        <td>{{ $payment->reference ?? '—' }}</td>
                        <td>{{ $payment->recordedBy?->name ?? '—' }}</td>
                        <td>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                @if($payment->receipt)
                                    <a href="{{ route('school.finances.payments.receipt', [$school->slug, $payment->id]) }}" class="btn btn-light">Reçu</a>
                                @endif
                                <a href="{{ route('school.finances.payments.edit', [$school->slug, $payment->id]) }}" class="btn btn-light">Modifier</a>
                                <form method="POST"
                                      action="{{ route('school.finances.payments.cancel', [$school->slug, $payment->id]) }}"
                                      onsubmit="var r = prompt('Motif de l’annulation :'); if (!r) return false; this.querySelector('[name=cancellation_reason]').value = r;">
                                    @csrf
                                    <input type="hidden" name="cancellation_reason" value="">
                                    <button type="submit" class="btn btn-light" style="color:#dc2626;">Annuler</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7"><div class="empty">Aucun paiement trouvé.</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $payments->links() }}
    </div>
</div>

@endsection
