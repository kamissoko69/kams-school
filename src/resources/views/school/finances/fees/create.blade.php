@extends('school.layout')

@section('title', 'Créer des frais scolaires')
@section('breadcrumb', 'Finances / Tarifs / Création')

@section('content')

<div class="page-heading">
    <div>
        <h1>Créer des frais scolaires</h1>
        <p class="subtitle">Associez un tarif à un niveau et une année scolaire.</p>
    </div>

    <a href="{{ route('school.finances.fees.index', $school->slug) }}" class="btn btn-light">← Retour</a>
</div>

@include('school.finances._nav')

<div class="panel">
    <div class="panel-head">
        <h2>Paramètres du tarif</h2>
    </div>

    <form method="POST" action="{{ route('school.finances.fees.store', $school->slug) }}">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="educational_level_id">Niveau d'enseignement *</label>
                <select id="educational_level_id" name="educational_level_id" required>
                    <option value="">Sélectionner un niveau</option>
                    @foreach($levels as $level)
                        <option value="{{ $level->id }}" @selected(old('educational_level_id') == $level->id)>
                            {{ $level->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="academic_year_id">Année scolaire *</label>
                <select id="academic_year_id" name="academic_year_id" required>
                    <option value="">Sélectionner une année</option>
                    @foreach($years as $year)
                        <option value="{{ $year->id }}" @selected(old('academic_year_id', $years->firstWhere('is_current', true)?->id) == $year->id)>
                            {{ $year->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="label">Libellé *</label>
                <input id="label" type="text" name="label" value="{{ old('label') }}" placeholder="Ex : Scolarité annuelle Primaire" required>
            </div>

            <div class="field">
                <label for="base_amount">Montant de base (XOF) *</label>
                <input id="base_amount" type="number" name="base_amount" step="0.01" min="0" value="{{ old('base_amount') }}" placeholder="150000" required>
            </div>

            <div class="field">
                <label for="currency">Devise *</label>
                <input id="currency" type="text" name="currency" value="{{ old('currency', 'XOF') }}" maxlength="3" readonly>
            </div>

            <div class="field">
                <label for="billing_frequency">Fréquence de facturation *</label>
                <select id="billing_frequency" name="billing_frequency" required>
                    <option value="annual" @selected(old('billing_frequency', 'annual') === 'annual')>Annuel</option>
                    <option value="termly" @selected(old('billing_frequency') === 'termly')>Par trimestre</option>
                    <option value="monthly" @selected(old('billing_frequency') === 'monthly')>Mensuel</option>
                </select>
            </div>

            <div class="field" style="display:flex;align-items:center;padding-top:26px;">
                <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;">
                    <input type="checkbox" name="is_active" value="1" style="width:auto;" @checked(old('is_active', true))>
                    Tarif actif
                </label>
            </div>

            <div class="form-actions">
                <a href="{{ route('school.finances.fees.index', $school->slug) }}" class="btn btn-light">Annuler</a>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </div>
    </form>
</div>

@endsection
