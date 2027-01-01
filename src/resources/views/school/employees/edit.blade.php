
@extends('school.layout')

@section('title', 'Modifier le personnel')
@section('breadcrumb', 'Personnel / Modification')

@section('content')

<div class="page-heading">
    <div>
        <h1>Modifier un membre du personnel</h1>
        <p class="subtitle">
            Modifiez les informations de {{ $employee->first_name }} {{ $employee->last_name }}.
        </p>
    </div>

    <a href="{{ route('school.employees.index', $school->slug) }}" class="btn btn-light">
        Retour à la liste
    </a>
</div>

@if($errors->any())
    <div class="alert alert-error">
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Modifier les informations</h2>
            <p class="muted">Matricule : {{ $employee->employee_number }}</p>
        </div>
    </div>

    <form
        method="POST"
        action="{{ route('school.employees.update', [$school->slug, $employee->id]) }}"
        enctype="multipart/form-data"
    >
        @csrf
        @method('PUT')

        <div class="section-title">Informations personnelles</div>

        <div class="form-grid">
            <div class="field">
                <label>Prénom *</label>
                <input type="text" name="first_name" value="{{ old('first_name', $employee->first_name) }}" required>
            </div>

            <div class="field">
                <label>Nom *</label>
                <input type="text" name="last_name" value="{{ old('last_name', $employee->last_name) }}" required>
            </div>

            <div class="field">
                <label>Sexe</label>
                <select name="gender">
                    <option value="">Sélectionner</option>
                    <option value="Masculin" @selected(old('gender', $employee->gender) === 'Masculin')>Masculin</option>
                    <option value="Féminin" @selected(old('gender', $employee->gender) === 'Féminin')>Féminin</option>
                    <option value="Autre" @selected(old('gender', $employee->gender) === 'Autre')>Autre</option>
                </select>
            </div>

            <div class="field">
                <label>Date de naissance</label>
                <input
                    type="date"
                    name="date_of_birth"
                    value="{{ old('date_of_birth', optional($employee->date_of_birth)->format('Y-m-d')) }}"
                >
            </div>

            <div class="field">
                <label>Lieu de naissance</label>
                <input type="text" name="place_of_birth" value="{{ old('place_of_birth', $employee->place_of_birth) }}">
            </div>

            <div class="field">
                <label>Nationalité</label>
                <input type="text" name="nationality" value="{{ old('nationality', $employee->nationality) }}">
            </div>
        </div>

        <div class="section-title">Coordonnées</div>

        <div class="form-grid">
            <div class="field">
                <label>Téléphone</label>
                <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}">
            </div>

            <div class="field">
                <label>Adresse e-mail</label>
                <input type="email" name="email" value="{{ old('email', $employee->email) }}">
            </div>

            <div class="field">
                <label>Adresse</label>
                <input type="text" name="address" value="{{ old('address', $employee->address) }}">
            </div>

            <div class="field">
                <label>Nouvelle photo</label>
                <input type="file" name="photo" accept="image/*">
                <small class="muted">Laissez vide pour conserver la photo actuelle.</small>

                @if($employee->photo)
                    <div style="margin-top:12px;">
                        <img
                            src="{{ asset('storage/' . $employee->photo) }}"
                            alt="Photo actuelle"
                            style="width:80px;height:80px;object-fit:cover;border-radius:12px;"
                        >
                    </div>
                @endif
            </div>
        </div>

        <div class="section-title">Informations professionnelles</div>

        <div class="form-grid">
            <div class="field">
                <label>Type de personnel *</label>
                <select name="employee_type" required>
                    <option value="teacher" @selected(old('employee_type', $employee->employee_type) === 'teacher')>Enseignant</option>
                    <option value="administrative" @selected(old('employee_type', $employee->employee_type) === 'administrative')>Personnel administratif</option>
                    <option value="supervisor" @selected(old('employee_type', $employee->employee_type) === 'supervisor')>Surveillant</option>
                    <option value="other" @selected(old('employee_type', $employee->employee_type) === 'other')>Autre</option>
                </select>
            </div>

            <div class="field">
                <label>Fonction / Poste *</label>
                <input type="text" name="position" value="{{ old('position', $employee->position) }}" required>
            </div>

            <div class="field">
                <label>Spécialité / Matière</label>
                <input type="text" name="specialty" value="{{ old('specialty', $employee->specialty) }}">
            </div>

            <div class="field">
                <label>Date de recrutement</label>
                <input
                    type="date"
                    name="hire_date"
                    value="{{ old('hire_date', optional($employee->hire_date)->format('Y-m-d')) }}"
                >
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ route('school.employees.index', $school->slug) }}" class="btn btn-light">
                Annuler
            </a>

            <button type="submit" class="btn btn-primary">
                Enregistrer les modifications
            </button>
        </div>
    </form>
</div>

@endsection
