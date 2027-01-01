
@extends('school.layout')

@section('title', 'Modifier un élève')
@section('breadcrumb', 'Élèves / Modification')

@section('content')

<div class="page-heading">
    <div>
        <h1>Modifier le dossier de l'élève</h1>
        <p class="subtitle">
            Modifiez les informations de {{ $student->first_name }} {{ $student->last_name }}.
        </p>
    </div>

    <a href="{{ route('school.students.index', $school->slug) }}" class="btn btn-light">
        ← Retour aux élèves
    </a>
</div>

@if($errors->any())
    <div class="panel" style="border-left:4px solid #dc2626;color:#b91c1c;margin-bottom:18px;padding:15px">
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul style="margin:8px 0 0 18px">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ route('school.students.update', [$school->slug, $student->id]) }}"
      enctype="multipart/form-data">

    @csrf
    @method('PUT')

    <div class="panel" style="margin-bottom:20px">
        <div class="panel-head">
            <h2>Informations personnelles</h2>
        </div>

        <div class="form-grid">

            <div class="field">
                <label>Matricule</label>
                <input value="{{ $student->student_number }}" disabled>
                <small>Le matricule ne peut pas être modifié.</small>
            </div>

            <div class="field">
                <label>Prénom *</label>
                <input name="first_name"
                       value="{{ old('first_name', $student->first_name) }}"
                       required>
            </div>

            <div class="field">
                <label>Nom *</label>
                <input name="last_name"
                       value="{{ old('last_name', $student->last_name) }}"
                       required>
            </div>

            <div class="field">
                <label>Sexe</label>
                <select name="gender">
                    <option value="">Sélectionner</option>
                    <option value="Masculin" @selected(old('gender', $student->gender) === 'Masculin')>
                        Masculin
                    </option>
                    <option value="Féminin" @selected(old('gender', $student->gender) === 'Féminin')>
                        Féminin
                    </option>
                </select>
            </div>

            <div class="field">
                <label>Date de naissance</label>
                <input type="date"
                       name="date_of_birth"
                       value="{{ old('date_of_birth', $student->date_of_birth?->format('Y-m-d')) }}">
            </div>

            <div class="field">
                <label>Lieu de naissance</label>
                <input name="place_of_birth"
                       value="{{ old('place_of_birth', $student->place_of_birth) }}">
            </div>

            <div class="field">
                <label>Nationalité</label>
                <input name="nationality"
                       value="{{ old('nationality', $student->nationality) }}">
            </div>

            <div class="field">
                <label>Téléphone de l'élève</label>
                <input name="phone"
                       value="{{ old('phone', $student->phone) }}">
            </div>

            <div class="field">
                <label>Adresse e-mail</label>
                <input type="email"
                       name="email"
                       value="{{ old('email', $student->email) }}">
            </div>

            <div class="field" style="grid-column:1/-1">
                <label>Adresse</label>
                <textarea name="address" rows="2">{{ old('address', $student->address) }}</textarea>
            </div>

            <div class="field">
                <label>Photo de l'élève</label>

                @if($student->photo)
                    <div style="margin-bottom:10px">
                        <img src="{{ asset('storage/'.$student->photo) }}"
                             alt="Photo actuelle"
                             style="width:85px;height:85px;object-fit:cover;border-radius:10px">
                        <div class="muted" style="font-size:12px;margin-top:5px">
                            Photo actuelle
                        </div>
                    </div>
                @endif

                <input type="file" name="photo" accept="image/*">
                <small>Laissez vide pour conserver la photo actuelle. 2 Mo maximum.</small>
            </div>

        </div>
    </div>

    <div class="panel" style="margin-bottom:20px">
        <div class="panel-head">
            <h2>Inscription scolaire</h2>
        </div>

        <div class="form-grid">

            <div class="field">
                <label>Classe</label>

                <select name="class_id">
                    <option value="">À affecter ultérieurement</option>

                    @foreach($classes as $class)
                        <option value="{{ $class->id }}"
                            @selected((string) old('class_id', $student->class_id) === (string) $class->id)>
                            {{ $class->name }} — {{ $class->academic_year }}
                            @if($class->status !== 'active')
                                (Inactive)
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Date d'inscription *</label>
                <input type="date"
                       name="enrollment_date"
                       value="{{ old('enrollment_date', $student->enrollment_date?->format('Y-m-d')) }}"
                       required>
            </div>

            <div class="field">
                <label>Statut de l'élève *</label>
                <select name="status" required>
                    <option value="active" @selected(old('status', $student->status) === 'active')>
                        Actif
                    </option>
                    <option value="inactive" @selected(old('status', $student->status) === 'inactive')>
                        Inactif
                    </option>
                </select>
            </div>

        </div>
    </div>

    <div class="panel" style="margin-bottom:20px">
        <div class="panel-head">
            <h2>Parent ou responsable légal</h2>
        </div>

        <div class="form-grid">

            <div class="field">
                <label>Nom complet du responsable *</label>
                <input name="guardian_name"
                       value="{{ old('guardian_name', $guardian?->full_name) }}"
                       required>
            </div>

            <div class="field">
                <label>Relation avec l'élève</label>

                <select name="guardian_relationship">
                    <option value="">Sélectionner</option>

                    @foreach(['Père', 'Mère', 'Tuteur', 'Tutrice', 'Autre'] as $relation)
                        <option value="{{ $relation }}"
                            @selected(old('guardian_relationship', $guardian?->relationship) === $relation)>
                            {{ $relation }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Téléphone du responsable *</label>
                <input name="guardian_phone"
                       value="{{ old('guardian_phone', $guardian?->phone) }}"
                       required>
            </div>

            <div class="field">
                <label>E-mail du responsable</label>
                <input type="email"
                       name="guardian_email"
                       value="{{ old('guardian_email', $guardian?->email) }}">
            </div>

            <div class="field" style="grid-column:1/-1">
                <label>Adresse du responsable</label>
                <textarea name="guardian_address" rows="2">{{ old('guardian_address', $guardian?->address) }}</textarea>
            </div>

        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:10px">
        <a href="{{ route('school.students.index', $school->slug) }}"
           class="btn btn-light">
            Annuler
        </a>

        <button type="submit" class="btn btn-primary">
            ✓ Enregistrer les modifications
        </button>
    </div>

</form>

@endsection
