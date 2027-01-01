@extends('school.layout')

@section('title', 'Créer une facture')
@section('breadcrumb', 'Finances / Factures / Création')

@section('content')

<div class="page-heading">
    <div>
        <h1>Créer une facture</h1>
        <p class="subtitle">Générez une facture liée ou non à un contrat de scolarité.</p>
    </div>

    <a href="{{ route('school.finances.invoices.index', $school->slug) }}" class="btn btn-light">← Retour</a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Informations de la facture</h2>
    </div>

    <form method="POST" action="{{ route('school.finances.invoices.store', $school->slug) }}">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="student_id">Élève *</label>
                <select id="student_id" name="student_id" required>
                    <option value="">Sélectionner un élève</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>
                            {{ $student->first_name }} {{ $student->last_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="student_fee_contract_id">Contrat de frais (optionnel)</label>
                <select id="student_fee_contract_id" name="student_fee_contract_id">
                    <option value="">Aucun contrat</option>
                    @foreach($contracts as $contract)
                        <option value="{{ $contract->id }}" @selected(old('student_fee_contract_id') == $contract->id)>
                            Contrat #{{ $contract->id }} — {{ $contract->student?->first_name }} {{ $contract->student?->last_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="invoice_number">Numéro de facture *</label>
                <input id="invoice_number" type="text" name="invoice_number" value="{{ old('invoice_number', 'FAC-' . now()->format('Ymd-His')) }}" required>
            </div>

            <div class="field">
                <label for="total_amount">Montant total (XOF) *</label>
                <input id="total_amount" type="number" name="total_amount" step="0.01" min="0" value="{{ old('total_amount') }}" required>
            </div>

            <div class="field">
                <label for="issue_date">Date d'émission *</label>
                <input id="issue_date" type="date" name="issue_date" value="{{ old('issue_date', now()->toDateString()) }}" required>
            </div>

            <div class="field">
                <label for="due_date">Date d'échéance *</label>
                <input id="due_date" type="date" name="due_date" value="{{ old('due_date', now()->addDays(30)->toDateString()) }}" required>
            </div>

            <div class="form-actions">
                <a href="{{ route('school.finances.invoices.index', $school->slug) }}" class="btn btn-light">Annuler</a>
                <button type="submit" class="btn btn-primary">Créer la facture</button>
            </div>
        </div>
    </form>
</div>

@endsection
