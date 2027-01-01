
@extends('school.layout')

@section('title', 'Inscrire un élève')
@section('breadcrumb', 'Élèves / Inscription')

@section('content')
<div class="page-heading">
    <div>
        <h1>Nouvelle inscription</h1>
        <p class="subtitle">Créez le dossier scolaire d'un nouvel élève.</p>
    </div>
    <a href="{{ route('school.students.index', $school->slug) }}" class="btn btn-light">← Retour aux élèves</a>
</div>

<form method="POST" action="{{ route('school.students.store', $school->slug) }}" enctype="multipart/form-data">
    @csrf

    <div class="panel" style="margin-bottom:20px">
        <div class="panel-head"><h2>Informations personnelles</h2></div>
        <div class="form-grid">
            <div class="field">
                <label>Prénom *</label>
                <input name="first_name" value="{{ old('first_name') }}" required placeholder="Prénom de l'élève">
            </div>
            <div class="field">
                <label>Nom *</label>
                <input name="last_name" value="{{ old('last_name') }}" required placeholder="Nom de famille">
            </div>
            <div class="field">
                <label>Sexe</label>
                <select name="gender">
                    <option value="">Sélectionner</option>
                    <option value="Masculin" @selected(old('gender') === 'Masculin')>Masculin</option>
                    <option value="Féminin" @selected(old('gender') === 'Féminin')>Féminin</option>
                </select>
            </div>
            <div class="field">
                <label>Date de naissance</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}">
            </div>
            <div class="field">
                <label>Lieu de naissance</label>
                <input name="place_of_birth" value="{{ old('place_of_birth') }}" placeholder="Ville">
            </div>
            <div class="field">
                <label>Nationalité</label>
                <input name="nationality" value="{{ old('nationality', 'Malienne') }}">
            </div>
            <div class="field">
                <label>Téléphone de l'élève</label>
                <input name="phone" value="{{ old('phone') }}" placeholder="+223 ...">
            </div>
            <div class="field">
                <label>Adresse e-mail</label>
                <input type="email" name="email" value="{{ old('email') }}">
            </div>
            <div class="field" style="grid-column:1/-1">
                <label>Adresse</label>
                <textarea name="address" rows="2" placeholder="Adresse de résidence">{{ old('address') }}</textarea>
            </div>
            <div class="field">
                <label>Photo de l'élève</label>
                <input type="file" name="photo" accept="image/*">
                <small>Format image, 2 Mo maximum.</small>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-bottom:20px">
        <div class="panel-head"><h2>Inscription scolaire</h2></div>
        <div class="form-grid">
            <div class="field">
                <label>Classe</label>
                <select name="class_id">
                    <option value="">À affecter ultérieurement</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>
                            {{ $class->name }} — {{ $class->academic_year }}
                        </option>
                    @endforeach
                </select>
                @if($classes->isEmpty())
                    <small>Aucune classe active. Vous pourrez affecter cet élève plus tard.</small>
                @endif
            </div>
            <div class="field">
                <label>Date d'inscription *</label>
                <input type="date" name="enrollment_date" value="{{ old('enrollment_date', now()->format('Y-m-d')) }}" required>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-bottom:20px">
        <div class="panel-head"><h2>Parent ou responsable légal</h2></div>
        <div class="form-grid">
            <div class="field">
                <label>Nom complet du responsable *</label>
                <input name="guardian_name" value="{{ old('guardian_name') }}" required placeholder="Nom et prénom">
            </div>
            <div class="field">
                <label>Relation avec l'élève</label>
                <select name="guardian_relationship">
                    <option value="">Sélectionner</option>
                    @foreach(['Père','Mère','Tuteur','Tutrice','Autre'] as $relation)
                        <option value="{{ $relation }}" @selected(old('guardian_relationship') === $relation)>{{ $relation }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Téléphone du responsable *</label>
                <input name="guardian_phone" value="{{ old('guardian_phone') }}" required placeholder="+223 ...">
            </div>
            <div class="field">
                <label>E-mail du responsable</label>
                <input type="email" name="guardian_email" value="{{ old('guardian_email') }}">
            </div>
            <div class="field" style="grid-column:1/-1">
                <label>Adresse du responsable</label>
                <textarea name="guardian_address" rows="2">{{ old('guardian_address') }}</textarea>
            </div>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:10px">
        <a href="{{ route('school.students.index', $school->slug) }}" class="btn btn-light">Annuler</a>
        <button type="submit" class="btn btn-primary">✓ Enregistrer l'inscription</button>
    </div>
</form>
@endsection
