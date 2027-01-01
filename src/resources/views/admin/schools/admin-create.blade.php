
@extends('admin.layout')

@section('title', 'Créer un administrateur')
@section('heading', 'Nouvel administrateur')

@section('content')
    <div class="toolbar">
        <div>
            <h1>Administrateur de l'école</h1>
            <p class="muted">{{ $school->name }}</p>
        </div>
    </div>

    <div class="panel">
        <p>
            Cet utilisateur pourra administrer l'espace de cet établissement.
        </p>

        <form method="POST"
              action="{{ route('admin.schools.admin.store', $school) }}">
            @csrf

            <div class="form-grid">
                <div class="field full">
                    <label>Nom complet</label>
                    <input type="text" name="name"
                           value="{{ old('name') }}"
                           required>
                </div>

                <div class="field full">
                    <label>Adresse e-mail</label>
                    <input type="email" name="email"
                           value="{{ old('email') }}"
                           required>
                </div>

                <div class="field">
                    <label>Mot de passe</label>
                    <input type="password" name="password"
                           minlength="12" required>
                </div>

                <div class="field">
                    <label>Confirmer le mot de passe</label>
                    <input type="password"
                           name="password_confirmation"
                           minlength="12" required>
                </div>
            </div>

            <div class="actions">
                <button class="btn" type="submit">
                    Créer l'administrateur
                </button>

                <a class="btn btn-secondary"
                   href="{{ route('admin.schools.show', $school) }}">
                    Annuler
                </a>
            </div>
        </form>
    </div>
@endsection
