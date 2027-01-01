@extends('school.layout')

@section('title', 'Facture ' . $invoice->invoice_number)
@section('breadcrumb', 'Finances / Facture')

@section('content')

<div class="page-heading">
    <div>
        <h1>Facture {{ $invoice->invoice_number }}</h1>
        <p class="subtitle">
            {{ $invoice->student?->first_name }} {{ $invoice->student?->last_name }}
            ({{ $invoice->student?->student_number }})
        </p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.finances.invoices.index', $school->slug) }}" class="btn btn-light">← Retour</a>
        @if($invoice->balance > 0)
            <a href="{{ route('school.finances.payments.create', ['school' => $school->slug, 'invoice_id' => $invoice->id, 'student_id' => $invoice->student_id]) }}"
               class="btn btn-primary">
                + Enregistrer un paiement
            </a>
        @endif
    </div>
</div>

@include('school.finances._nav')

<div class="stats">
    <div class="stat">
        <div class="stat-top"><span>Montant total</span><span class="stat-icon">◇</span></div>
        <div class="stat-number">{{ number_format($invoice->total_amount, 0, ',', ' ') }} XOF</div>
        <div class="stat-note">Émise le {{ $invoice->issue_date?->format('d/m/Y') }}</div>
    </div>

    <div class="stat">
        <div class="stat-top"><span>Déjà payé</span><span class="stat-icon">✓</span></div>
        <div class="stat-number">{{ number_format($invoice->amount_paid, 0, ',', ' ') }} XOF</div>
        <div class="stat-note">Statut : {{ ucfirst(str_replace('_', ' ', $invoice->status)) }}</div>
    </div>

    <div class="stat">
        <div class="stat-top"><span>Solde restant</span><span class="stat-icon">!</span></div>
        <div class="stat-number" style="color:{{ $invoice->balance > 0 ? '#b42318' : '#15803d' }};">
            {{ number_format($invoice->balance, 0, ',', ' ') }} XOF
        </div>
        <div class="stat-note">Échéance le {{ $invoice->due_date?->format('d/m/Y') }}</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Paiements enregistrés sur cette facture</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Montant</th>
                    <th>Moyen</th>
                    <th>Référence</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoice->payments as $payment)
                    <tr>
                        <td>{{ $payment->payment_date?->format('d/m/Y') }}</td>
                        <td><strong>{{ number_format($payment->amount, 0, ',', ' ') }} XOF</strong></td>
                        <td>{{ $payment->method_label }}</td>
                        <td>{{ $payment->reference ?: '—' }}</td>
                        <td>
                            @if($payment->receipt)
                                <a href="{{ route('school.finances.payments.receipt', [$school->slug, $payment->id]) }}" class="btn btn-light">Reçu</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5"><div class="empty">Aucun paiement enregistré pour cette facture.</div></td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
