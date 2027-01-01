
@extends('school.layout')

@section('title', 'Ajouter une matière')
@section('breadcrumb', 'Matières / Nouvelle matière')

@section('content')

<div class="page-heading">
    <div>
        <h1>Ajouter une matière</h1>
        <p class="subtitle">Enregistrez une nouvelle matière dans votre établissement.</p>
    </div>

    <a href="{{ route('school.subjects.index', $school->slug) }}" class="btn btn-light">
        ← Retour aux matières
    </a>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Veuillez corriger les erreurs suivantes :</strong>
        <ul style="margin:8px 0 0 18px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="panel" style="max-width:850px;">

    <div class="section-title">
        Informations générales
    </div>

    <form method="POST" action="{{ route('school.subjects.store', $school->slug) }}">
        @csrf

        <div class="form-grid">

            <div class="field">
                <label for="name">Nom de la matière *</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    placeholder="Exemple : Mathématiques"
                    maxlength="150"
                    required
                >
            </div>

            <div class="field">
                <label for="code">Code de la matière</label>
                <input
                    type="text"
                    id="code"
                    name="code"
                    value="{{ old('code') }}"
                    placeholder="Exemple : MATH"
                    maxlength="30"
                >
            </div>

            <div class="field" style="grid-column:1 / -1;">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                    maxlength="2000"
                    placeholder="Description facultative de la matière..."
                >{{ old('description') }}</textarea>
            </div>

            <div class="field">
                <label for="status">Statut *</label>
                <select id="status" name="status" required>
                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>
                        Active
                    </option>
                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>
                        Inactive
                    </option>
                </select>
            </div>

        </div>

        <div class="form-actions" style="margin-top:25px;">
            <a href="{{ route('school.subjects.index', $school->slug) }}"
               class="btn btn-light">
                Annuler
            </a>

            <button type="submit" class="btn btn-primary">
                Enregistrer la matière
            </button>
        </div>

    </form>

</div>

@endsection
