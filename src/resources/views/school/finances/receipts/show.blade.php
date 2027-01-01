@extends('school.layout')

@section('title', 'Reçu #' . $receipt->receipt_number)
@section('breadcrumb', 'Finances / Reçu')

@section('content')

<div class="page-heading">
    <div>
        <h1>Reçu #{{ $receipt->receipt_number }}</h1>
        <p class="subtitle">Émis le {{ $receipt->issued_at?->format('d/m/Y à H:i') }}</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.finances.payments.index', $school->slug) }}" class="btn btn-light">← Retour</a>
        <a href="{{ route('school.finances.receipts.print', [$school->slug, $receipt->id]) }}"
           target="_blank"
           class="btn btn-primary">
            Imprimer
        </a>
    </div>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Détails du reçu</h2>
    </div>

    <div class="table-wrap">
        <table>
            <tbody>
                <tr>
                    <th>Numéro de reçu</th>
                    <td><strong>{{ $receipt->receipt_number }}</strong></td>
                </tr>
                <tr>
                    <th>Élève</th>
                    <td>{{ $receipt->payment?->student?->first_name }} {{ $receipt->payment?->student?->last_name }} ({{ $receipt->payment?->student?->student_number }})</td>
                </tr>
                <tr>
                    <th>Montant payé</th>
                    <td><strong>{{ number_format($receipt->payment?->amount ?? 0, 0, ',', ' ') }} XOF</strong></td>
                </tr>
                <tr>
                    <th>Moyen de paiement</th>
                    <td>{{ $receipt->payment?->method_label }}</td>
                </tr>
                <tr>
                    <th>Date de paiement</th>
                    <td>{{ $receipt->payment?->payment_date?->format('d/m/Y') }}</td>
                </tr>
                <tr>
                    <th>Émis par</th>
                    <td>{{ $receipt->payment?->recordedBy?->name ?? '—' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@endsection
