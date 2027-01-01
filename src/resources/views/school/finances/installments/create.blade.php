@extends('school.layout')

@section('title', 'Créer une échéance')
@section('breadcrumb', 'Finances / Échéanciers / Création')

@section('content')

<div class="page-heading">
    <div>
        <h1>Créer une échéance de paiement</h1>
        <p class="subtitle">Ajoutez une tranche manuellement à un contrat actif.</p>
    </div>

    <a href="{{ route('school.finances.installments.index', $school->slug) }}" class="btn btn-light">← Retour</a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Détails de l'échéance</h2>
    </div>

    <form method="POST" action="{{ route('school.finances.installments.store', $school->slug) }}">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="student_fee_contract_id">Contrat de frais *</label>
                <select id="student_fee_contract_id" name="student_fee_contract_id" required>
                    <option value="">Sélectionner un contrat</option>
                    @foreach($contracts as $contract)
                        <option value="{{ $contract->id }}" @selected(old('student_fee_contract_id') == $contract->id)>
                            {{ $contract->student?->first_name }} {{ $contract->student?->last_name }} — {{ number_format($contract->total_amount, 0, ',', ' ') }} XOF
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="installment_number">Numéro d'échéance *</label>
                <input id="installment_number" type="number" name="installment_number" min="1" value="{{ old('installment_number', 1) }}" required>
            </div>

            <div class="field">
                <label for="due_date">Date d'échéance *</label>
                <input id="due_date" type="date" name="due_date" value="{{ old('due_date') }}" required>
            </div>

            <div class="field">
                <label for="amount_due">Montant dû (XOF) *</label>
                <input id="amount_due" type="number" name="amount_due" step="0.01" min="0" value="{{ old('amount_due') }}" required>
            </div>

            <div class="form-actions">
                <a href="{{ route('school.finances.installments.index', $school->slug) }}" class="btn btn-light">Annuler</a>
                <button type="submit" class="btn btn-primary">Créer l'échéance</button>
            </div>
        </div>
    </form>
</div>

@endsection
