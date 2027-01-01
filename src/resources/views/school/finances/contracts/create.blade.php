@extends('school.layout')

@section('title', 'Nouveau contrat élève')
@section('breadcrumb', 'Finances / Nouveau contrat')

@section('content')

<div class="page-heading">
    <div>
        <h1>Nouveau contrat de scolarité</h1>
        <p class="subtitle">Calculez le montant net et générez automatiquement les tranches de paiement.</p>
    </div>

    <a href="{{ route('school.finances.contracts.index', $school->slug) }}" class="btn btn-light">← Retour aux contrats</a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Détails du contrat</h2>
    </div>

    <form method="POST" action="{{ route('school.finances.contracts.store', $school->slug) }}">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="student_id">Élève *</label>
                <select id="student_id" name="student_id" required>
                    <option value="">Choisir un élève</option>
                    @foreach($students as $student)
                        <option value="{{ $student->id }}" @selected(old('student_id') == $student->id)>
                            {{ $student->first_name }} {{ $student->last_name }} ({{ $student->student_number }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="academic_year_id">Année scolaire *</label>
                <select id="academic_year_id" name="academic_year_id" required>
                    <option value="">Choisir une année</option>
                    @foreach($years as $year)
                        <option value="{{ $year->id }}" @selected(old('academic_year_id', $years->firstWhere('is_current', true)?->id) == $year->id)>
                            {{ $year->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="educational_level_id">Niveau *</label>
                <select id="educational_level_id" name="educational_level_id" required>
                    <option value="">Choisir un niveau</option>
                    @foreach($levels as $level)
                        <option value="{{ $level->id }}" @selected(old('educational_level_id') == $level->id)>
                            {{ $level->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="base_amount">Montant de base (XOF) *</label>
                <input id="base_amount" type="number" name="base_amount" step="0.01" min="0" value="{{ old('base_amount') }}" placeholder="Ex : 150000" required>
            </div>

            <div class="field">
                <label for="discount_type">Type de remise</label>
                <select id="discount_type" name="discount_type">
                    <option value="">Aucune remise</option>
                    <option value="fixed" @selected(old('discount_type') === 'fixed')>Montant fixe (XOF)</option>
                    <option value="percentage" @selected(old('discount_type') === 'percentage')>Pourcentage (%)</option>
                </select>
            </div>

            <div class="field">
                <label for="discount_amount">Valeur de la remise</label>
                <input id="discount_amount" type="number" name="discount_amount" step="0.01" min="0" value="{{ old('discount_amount', 0) }}">
            </div>

            <div class="field">
                <label for="additional_fees_total">Frais annexes (tenue, cantine, transport...)</label>
                <input id="additional_fees_total" type="number" name="additional_fees_total" step="0.01" min="0" value="{{ old('additional_fees_total', 0) }}">
            </div>

            <div class="field">
                <label for="installments_count">Générer automatiquement (tranches)</label>
                <input id="installments_count" type="number" name="installments_count" min="0" max="12" value="{{ old('installments_count', 3) }}">
                <small>Laissez 0 pour ne pas générer d'échéances automatiquement.</small>
            </div>

            <div class="field">
                <label for="first_due_date">Date de la 1ère échéance</label>
                <input id="first_due_date" type="date" name="first_due_date" value="{{ old('first_due_date', now()->toDateString()) }}">
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
            </div>

            <div class="form-actions">
                <a href="{{ route('school.finances.contracts.index', $school->slug) }}" class="btn btn-light">Annuler</a>
                <button type="submit" class="btn btn-primary">Créer le contrat</button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const fees = @json($fees->map(fn($f) => [
        'educational_level_id' => $f->educational_level_id,
        'academic_year_id' => $f->academic_year_id,
        'base_amount' => (float) $f->base_amount,
    ]));

    const levelEl = document.getElementById('educational_level_id');
    const yearEl = document.getElementById('academic_year_id');
    const amountEl = document.getElementById('base_amount');

    function syncAmount() {
        const lvl = Number(levelEl.value);
        const yr = Number(yearEl.value);
        const found = fees.find(f => f.educational_level_id === lvl && f.academic_year_id === yr);
        if (found && !amountEl.dataset.touched) {
            amountEl.value = found.base_amount;
        }
    }

    amountEl.addEventListener('input', () => { amountEl.dataset.touched = '1'; });
    levelEl.addEventListener('change', syncAmount);
    yearEl.addEventListener('change', syncAmount);
});
</script>

@endsection
