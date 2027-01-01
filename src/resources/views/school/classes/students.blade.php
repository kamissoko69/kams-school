@extends('school.layout')

@section('title', 'Élèves — ' . $schoolClass->name)
@section('breadcrumb', 'Classes / ' . $schoolClass->name . ' / Élèves')

@section('content')

<div class="page-heading">
    <div>
        <h1>Élèves de {{ $schoolClass->name }}</h1>
        <p class="subtitle">
            {{ $schoolClass->level ?: 'Niveau non précisé' }}
            · Année scolaire {{ $schoolClass->academic_year }}
            · {{ $students->total() }} élève(s)
        </p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.classes.show', [$school->slug, $schoolClass->id]) }}"
           class="btn btn-light">
            ← Retour à la classe
        </a>
        <a href="{{ route('school.students.create', ['school' => $school->slug, 'class_id' => $schoolClass->id]) }}"
           class="btn btn-primary">
            + Inscrire un élève
        </a>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Liste des élèves inscrits</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Matricule</th>
                    <th>Élève</th>
                    <th>Sexe</th>
                    <th>Date de naissance</th>
                    <th>Téléphone</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $student)
                    <tr>
                        <td>{{ $student->student_number }}</td>
                        <td>
                            <div class="student-cell">
                                <div class="student-initial">
                                    {{ mb_strtoupper(mb_substr($student->first_name, 0, 1)) }}
                                </div>
                                <span>{{ $student->first_name }} {{ $student->last_name }}</span>
                            </div>
                        </td>
                        <td>{{ $student->gender ?: '—' }}</td>
                        <td>{{ $student->date_of_birth?->format('d/m/Y') ?: '—' }}</td>
                        <td>{{ $student->phone ?: '—' }}</td>
                        <td>
                            <span class="pill">
                                {{ $student->status === 'active' ? 'Actif' : 'Inactif' }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('school.students.edit', [$school->slug, $student->id]) }}"
                               class="btn btn-light">
                                Modifier
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                Aucun élève inscrit dans cette classe pour le moment.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($students->hasPages())
        <div class="pagination">
            {{ $students->links() }}
        </div>
    @endif
</div>

@endsection
