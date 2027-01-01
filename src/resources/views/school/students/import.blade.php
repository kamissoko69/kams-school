
@extends('school.layout')

@section('title', 'Importer des élèves')
@section('breadcrumb', 'Importation des élèves')

@section('content')
<div class="page-heading">
    <div>
        <h1>Importer des élèves</h1>
        <p class="subtitle">Ajoutez plusieurs élèves à votre établissement depuis un fichier Excel.</p>
    </div>
    <a href="{{ route('school.students.index', $school->slug) }}" class="btn btn-light">
        Retour aux élèves
    </a>
</div>

@if ($errors->any())
    <div class="panel" style="border-left:4px solid #dc2626;color:#b91c1c;margin-bottom:18px;padding:15px">
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="panel" style="margin-bottom:20px">
    <div class="panel-head">
        <h2>1. Télécharger le modèle Excel</h2>
    </div>
    <p class="muted">Utilisez notre modèle pour préparer votre liste. Ne modifiez pas les noms des colonnes de la première ligne.</p>
    <a href="{{ route('school.students.import.template', $school->slug) }}" class="btn btn-light">
        Télécharger le modèle Excel
    </a>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>2. Sélectionner le fichier à importer</h2>
    </div>

    <form method="POST"
          action="{{ route('school.students.import.preview', $school->slug) }}"
          enctype="multipart/form-data">
        @csrf

        <div style="margin-bottom:18px">
            <label for="class_id" style="display:block;font-weight:600;margin-bottom:8px">
                Classe de destination *
            </label>
            <select id="class_id" name="class_id" required
                    style="width:100%;padding:12px;border:1px solid #ddd;border-radius:8px">
                <option value="">Choisir une classe</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>
                        {{ $class->name }} — {{ $class->academic_year }}
                    </option>
                @endforeach
            </select>
        </div>

        <div style="margin-bottom:18px">
            <label for="file" style="display:block;font-weight:600;margin-bottom:8px">
                Fichier Excel *
            </label>
            <input type="file" id="file" name="file" accept=".xlsx,.xls,.csv" required
                   style="width:100%;padding:12px;border:1px dashed #bbb;border-radius:8px">
            <p class="muted" style="font-size:12px;margin-top:7px">
                Formats acceptés : XLSX, XLS et CSV. Taille maximale : 5 Mo. Maximum : 500 élèves.
            </p>
        </div>

        <button type="submit" class="btn btn-primary">
            Vérifier et afficher l'aperçu
        </button>
    </form>
</div>

<div class="panel" style="margin-top:20px">
    <h2>Colonnes du fichier</h2>
    <p class="muted">Les colonnes matricule, sexe, date de naissance, coordonnées et informations du parent peuvent rester vides. Le prénom et le nom sont obligatoires. Si tu renseignes le nom du parent, son téléphone devient obligatoire.</p>
</div>
@endsection
