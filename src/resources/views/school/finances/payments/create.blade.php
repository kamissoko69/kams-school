@extends('school.layout')

@section('title', 'Enregistrer un paiement')
@section('breadcrumb', 'Finances / Paiements / Création')

@section('content')

<div class="page-heading">
    <div>
        <h1>Enregistrer un paiement</h1>
        <p class="subtitle">Un reçu numéroté sera généré automatiquement après l'enregistrement.</p>
    </div>

    <a href="{{ route('school.finances.payments.index', $school->slug) }}" class="btn btn-light">← Retour</a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Détails du règlement</h2>
    </div>

    <form method="POST" action="{{ route('school.finances.payments.store', $school->slug) }}">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="student_id">Élève *</label>
                <select id="student_id" name="student_id" required>
                    <option value="">Sélectionner un élève</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id', $preselectedStudentId) == $student->id)>
                            {{ $student->first_name }} {{ $student->last_name }} ({{ $student->student_number }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="invoice_id">Facture liée (optionnel)</label>
                <select id="invoice_id" name="invoice_id">
                    <option value="">Aucune facture</option>
                    @foreach($invoices as $invoice)
                        <option value="{{ $invoice->id }}" @selected(old('invoice_id', $preselectedInvoiceId) == $invoice->id)>
                            {{ $invoice->invoice_number }} — {{ $invoice->student?->first_name }} {{ $invoice->student?->last_name }} (reste {{ number_format($invoice->balance, 0, ',', ' ') }} XOF)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="fee_installment_id">Échéance liée (optionnel)</label>
                <select id="fee_installment_id" name="fee_installment_id">
                    <option value="">Aucune échéance</option>
                    @foreach($installments as $installment)
                        <option value="{{ $installment->id }}" @selected(old('fee_installment_id') == $installment->id)>
                            Tranche #{{ $installment->installment_number }} — {{ $installment->student?->first_name }} {{ $installment->student?->last_name }} (reste {{ number_format($installment->balance, 0, ',', ' ') }} XOF)
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="payment_date">Date de paiement *</label>
                <input id="payment_date" type="date" name="payment_date" value="{{ old('payment_date', now()->toDateString()) }}" required>
            </div>

            <div class="field">
                <label for="amount">Montant (XOF) *</label>
                <input id="amount" type="number" name="amount" step="0.01" min="0.01" value="{{ old('amount') }}" placeholder="Ex : 50000" required>
            </div>

            <div class="field">
                <label for="method">Moyen de paiement *</label>
                <select id="method" name="method" required>
                    @foreach(\App\Models\Payment::METHODS as $key => $label)
                        <option value="{{ $key }}" @selected(old('method', 'cash') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="reference">Référence transaction</label>
                <input id="reference" type="text" name="reference" value="{{ old('reference') }}" placeholder="Ex : ID Orange Money / N° chèque">
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2" placeholder="Informations complémentaires">{{ old('notes') }}</textarea>
            </div>

            <div class="form-actions">
                <a href="{{ route('school.finances.payments.index', $school->slug) }}" class="btn btn-light">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer le paiement</button>
            </div>
        </div>
    </form>
</div>

@endsection
