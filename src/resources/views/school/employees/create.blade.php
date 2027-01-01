
@extends('school.layout')

@section('title', 'Ajouter un membre')
@section('breadcrumb', 'Personnel / Ajouter')

@section('content')

<div class="page-heading">
    <div>
        <h1>Ajouter un membre du personnel</h1>
        <p class="subtitle">Enregistrez les informations d'un enseignant ou d'un employé.</p>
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
            <h2>Informations professionnelles et personnelles</h2>
            <p class="muted">Les champs marqués d'un astérisque sont obligatoires.</p>
        </div>
    </div>

    <form
        method="POST"
        action="{{ route('school.employees.store', $school->slug) }}"
        enctype="multipart/form-data"
    >
        @csrf

        <div class="section-title">Informations personnelles</div>

        <div class="form-grid">
            <div class="field">
                <label>Prénom *</label>
                <input type="text" name="first_name" value="{{ old('first_name') }}" required>
            </div>

            <div class="field">
                <label>Nom *</label>
                <input type="text" name="last_name" value="{{ old('last_name') }}" required>
            </div>

            <div class="field">
                <label>Sexe</label>
                <select name="gender">
                    <option value="">Sélectionner</option>
                    <option value="Masculin" @selected(old('gender') === 'Masculin')>Masculin</option>
                    <option value="Féminin" @selected(old('gender') === 'Féminin')>Féminin</option>
                    <option value="Autre" @selected(old('gender') === 'Autre')>Autre</option>
                </select>
            </div>

            <div class="field">
                <label>Date de naissance</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}">
            </div>

            <div class="field">
                <label>Lieu de naissance</label>
                <input type="text" name="place_of_birth" value="{{ old('place_of_birth') }}">
            </div>

            <div class="field">
                <label>Nationalité</label>
                <input type="text" name="nationality" value="{{ old('nationality', 'Malienne') }}">
            </div>
        </div>

        <div class="section-title">Coordonnées</div>

        <div class="form-grid">
            <div class="field">
                <label>Téléphone</label>
                <input type="text" name="phone" value="{{ old('phone') }}">
            </div>

            <div class="field">
                <label>Adresse e-mail</label>
                <input type="email" name="email" value="{{ old('email') }}">
            </div>

            <div class="field">
                <label>Adresse</label>
                <input type="text" name="address" value="{{ old('address') }}">
            </div>

            <div class="field">
                <label>Photo du membre</label>
                <input type="file" name="photo" accept="image/*">
                <small class="muted">Image JPG, PNG ou autre format accepté. Maximum 2 Mo.</small>
            </div>
        </div>

        <div class="section-title">Informations professionnelles</div>

        <div class="form-grid">
            <div class="field">
                <label>Type de personnel *</label>
                <select name="employee_type" required>
                    <option value="">Sélectionner</option>
                    <option value="teacher" @selected(old('employee_type') === 'teacher')>Enseignant</option>
                    <option value="administrative" @selected(old('employee_type') === 'administrative')>Personnel administratif</option>
                    <option value="supervisor" @selected(old('employee_type') === 'supervisor')>Surveillant</option>
                    <option value="other" @selected(old('employee_type') === 'other')>Autre</option>
                </select>
            </div>

            <div class="field">
                <label>Fonction / Poste *</label>
                <input
                    type="text"
                    name="position"
                    value="{{ old('position') }}"
                    placeholder="Ex : Professeur de mathématiques"
                    required
                >
            </div>

            <div class="field">
                <label>Spécialité / Matière</label>
                <input
                    type="text"
                    name="specialty"
                    value="{{ old('specialty') }}"
                    placeholder="Ex : Mathématiques"
                >
            </div>

            <div class="field">
                <label>Date de recrutement</label>
                <input type="date" name="hire_date" value="{{ old('hire_date') }}">
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ route('school.employees.index', $school->slug) }}" class="btn btn-light">
                Annuler
            </a>

            <button type="submit" class="btn btn-primary">
                Enregistrer le membre
            </button>
        </div>
    </form>
</div>

@endsection
