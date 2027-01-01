@extends('school.layout')

@section('title', 'Modifier l’échéance #' . $installment->installment_number)
@section('breadcrumb', 'Finances / Échéanciers / Modification')

@section('content')

<div class="page-heading">
    <div>
        <h1>Modifier l’échéance #{{ $installment->installment_number }}</h1>
        <p class="subtitle">Élève : {{ $installment->student?->first_name }} {{ $installment->student?->last_name }}</p>
    </div>

    <a href="{{ route('school.finances.installments.index', $school->slug) }}" class="btn btn-light">← Retour</a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Détails de l'échéance</h2>
    </div>

    <form method="POST" action="{{ route('school.finances.installments.update', [$school->slug, $installment->id]) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="field">
                <label for="due_date">Date d'échéance *</label>
                <input id="due_date" type="date" name="due_date" value="{{ old('due_date', $installment->due_date?->format('Y-m-d')) }}" required>
            </div>

            <div class="field">
                <label for="amount_due">Montant dû (XOF) *</label>
                <input id="amount_due" type="number" name="amount_due" step="0.01" min="0" value="{{ old('amount_due', $installment->amount_due) }}" required>
            </div>

            <div class="field">
                <label for="status">Statut *</label>
                <select id="status" name="status" required>
                    <option value="pending" @selected(old('status', $installment->status) === 'pending')>En attente</option>
                    <option value="partial" @selected(old('status', $installment->status) === 'partial')>Partiellement payé</option>
                    <option value="paid" @selected(old('status', $installment->status) === 'paid')>Payé</option>
                    <option value="overdue" @selected(old('status', $installment->status) === 'overdue')>Impayé</option>
                </select>
            </div>

            <div class="form-actions">
                <a href="{{ route('school.finances.installments.index', $school->slug) }}" class="btn btn-light">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </div>
    </form>
</div>

@endsection
