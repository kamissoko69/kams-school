@extends('school.layout')

@section('title', 'Modifier le paiement #' . $payment->id)
@section('breadcrumb', 'Finances / Paiements / Modification')

@section('content')

<div class="page-heading">
    <div>
        <h1>Modifier le paiement #{{ $payment->id }}</h1>
        <p class="subtitle">
            {{ $payment->student?->first_name }} {{ $payment->student?->last_name }}
            · {{ number_format($payment->amount, 0, ',', ' ') }} XOF
        </p>
    </div>

    <a href="{{ route('school.finances.payments.index', $school->slug) }}" class="btn btn-light">← Retour</a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Informations du paiement</h2>
    </div>

    <form method="POST" action="{{ route('school.finances.payments.update', [$school->slug, $payment->id]) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="field">
                <label for="student_id">Élève *</label>
                <select id="student_id" name="student_id" required>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id', $payment->student_id) == $student->id)>
                            {{ $student->first_name }} {{ $student->last_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="invoice_id">Facture liée</label>
                <select id="invoice_id" name="invoice_id">
                    <option value="">Aucune facture</option>
                    @foreach($invoices as $invoice)
                        <option value="{{ $invoice->id }}" @selected(old('invoice_id', $payment->invoice_id) == $invoice->id)>
                            {{ $invoice->invoice_number }} — {{ $invoice->student?->first_name }} {{ $invoice->student?->last_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="fee_installment_id">Échéance liée</label>
                <select id="fee_installment_id" name="fee_installment_id">
                    <option value="">Aucune échéance</option>
                    @foreach($installments as $installment)
                        <option value="{{ $installment->id }}" @selected(old('fee_installment_id', $payment->fee_installment_id) == $installment->id)>
                            Tranche #{{ $installment->installment_number }} — {{ $installment->student?->first_name }} {{ $installment->student?->last_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="payment_date">Date de paiement *</label>
                <input id="payment_date" type="date" name="payment_date" value="{{ old('payment_date', $payment->payment_date?->format('Y-m-d')) }}" required>
            </div>

            <div class="field">
                <label for="amount">Montant (XOF) *</label>
                <input id="amount" type="number" name="amount" step="0.01" min="0.01" value="{{ old('amount', $payment->amount) }}" required>
            </div>

            <div class="field">
                <label for="method">Moyen de paiement *</label>
                <select id="method" name="method" required>
                    @foreach(\App\Models\Payment::METHODS as $key => $label)
                        <option value="{{ $key }}" @selected(old('method', $payment->method) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="reference">Référence transaction</label>
                <input id="reference" type="text" name="reference" value="{{ old('reference', $payment->reference) }}">
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes', $payment->notes) }}</textarea>
            </div>

            <div class="form-actions">
                <a href="{{ route('school.finances.payments.index', $school->slug) }}" class="btn btn-light">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
        </div>
    </form>
</div>

@endsection
