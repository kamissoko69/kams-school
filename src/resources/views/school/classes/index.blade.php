
@extends('school.layout')

@section('title', 'Classes et niveaux')
@section('breadcrumb', 'Classes')

@section('content')

<div class="page-heading">
    <div>
        <h1>Classes et niveaux</h1>
        <p class="subtitle">Organisez les classes et suivez les effectifs de votre établissement.</p>
    </div>

    <a href="{{ route('school.classes.create', $school->slug) }}" class="btn btn-primary">
        + Nouvelle classe
    </a>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-top">Total des classes <span class="stat-icon">▦</span></div>
        <div class="stat-number">{{ $totalClasses }}</div>
        <div class="stat-note">Toutes les classes enregistrées</div>
    </div>

    <div class="stat">
        <div class="stat-top">Élèves inscrits <span class="stat-icon">♙</span></div>
        <div class="stat-number">{{ $totalStudents }}</div>
        <div class="stat-note">Effectif total de l'établissement</div>
    </div>

    <div class="stat">
        <div class="stat-top">Classes actives <span class="stat-icon">✓</span></div>
        <div class="stat-number">{{ $activeClasses }}</div>
        <div class="stat-note">Classes actuellement ouvertes</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Liste des classes</h2>
        <span class="muted">{{ $totalClasses }} classe(s)</span>
    </div>

    @if($classes->isEmpty())
        <div class="empty">
            <div style="font-size:38px;margin-bottom:12px">▦</div>
            <strong>Aucune classe pour le moment</strong>
            <p>Commencez par créer votre première classe.</p>
            <a href="{{ route('school.classes.create', $school->slug) }}" class="btn btn-primary">
                Créer une classe
            </a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Classe</th>
                        <th>Niveau</th>
                        <th>Année scolaire</th>
                        <th>Effectif</th>
                        <th>Capacité</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($classes as $class)
                        <tr>
                            <td>
                                <strong>{{ $class->name }}</strong>
                            </td>
                            <td>{{ $class->level ?: '—' }}</td>
                            <td>{{ $class->academic_year }}</td>
                            <td><strong>{{ $class->students_count }}</strong></td>
                            <td>{{ $class->capacity ?: 'Non définie' }}</td>
                            <td>
                                <span class="pill"
                                    style="{{ $class->status !== 'active' ? 'background:#fff0e0;color:#a15c00' : '' }}">
                                    {{ $class->status === 'active' ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>
                                <div style="display:flex;gap:8px;flex-wrap:wrap">
                                    <a class="btn btn-light"
                                    href="{{ route('school.classes.show', [$school->slug, $class->id]) }}">
                                        Voir
                                    </a>

                                    <a class="btn btn-primary"
                                    href="{{ route('school.classes.edit', [$school->slug, $class->id]) }}">
                                        Modifier
                                    </a>

                                    <form
                                        action="{{ route('school.classes.destroy', [$school->slug, $class->id]) }}"
                                        method="POST"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer cette classe ?')"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-light"
                                            style="color:#dc2626;border:1px solid #fecaca">
                                            Supprimer
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@endsection
