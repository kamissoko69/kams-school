@extends('school.layout')

@section('title', 'Reçu #' . ($payment->receipt?->receipt_number ?? '—'))
@section('breadcrumb', 'Finances / Reçu')

@section('content')

<div class="page-heading">
    <div>
        <h1>Reçu de paiement #{{ $payment->receipt->receipt_number }}</h1>
        <p class="subtitle">{{ $school->name }} · Émis le {{ $payment->receipt->issued_at?->format('d/m/Y à H:i') }}</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.finances.payments.index', $school->slug) }}" class="btn btn-light">← Retour aux paiements</a>
        <a href="{{ route('school.finances.receipts.print', [$school->slug, $payment->receipt->id]) }}"
           target="_blank"
           class="btn btn-primary">
            Imprimer le reçu
        </a>
    </div>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Quittance scolaire</h2>
        <span class="pill">{{ $payment->receipt->receipt_number }}</span>
    </div>

    <div class="table-wrap">
        <table>
            <tbody>
                <tr>
                    <th>Élève</th>
                    <td><strong>{{ $payment->student?->first_name }} {{ $payment->student?->last_name }}</strong> ({{ $payment->student?->student_number }})</td>
                </tr>
                <tr>
                    <th>Date de paiement</th>
                    <td>{{ $payment->payment_date?->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <th>Moyen de paiement</th>
                    <td>{{ $payment->method_label }}</td>
                </tr>
                @if($payment->reference)
                    <tr>
                        <th>Référence</th>
                        <td>{{ $payment->reference }}</td>
                    </tr>
                @endif
                <tr>
                    <th>Montant encaissé</th>
                    <td style="font-size:16px;font-weight:800;color:#15803d;">
                        {{ number_format($payment->amount, 0, ',', ' ') }} XOF
                    </td>
                </tr>
                <tr>
                    <th>Encaissé par</th>
                    <td>{{ $payment->recordedBy?->name ?? 'Administrateur' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@endsection
