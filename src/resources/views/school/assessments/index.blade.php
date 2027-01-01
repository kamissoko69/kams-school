@extends('school.layout')

@section('title', 'Notes & examens')
@section('breadcrumb', 'Notes & examens')

@section('content')

<div class="page-heading">
    <div>
        <h1>Notes & examens</h1>
        <p class="subtitle">Créez vos devoirs, interrogations et compositions puis saisissez les notes sur 20.</p>
    </div>

    <a href="{{ route('school.assessments.create', $school->slug) }}" class="btn btn-primary">
        + Nouvelle évaluation
    </a>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>Évaluations créées</span>
            <span class="stat-icon">✎</span>
        </div>
        <div class="stat-number">{{ $totalAssessments }}</div>
        <div class="stat-note">Devoirs & compositions</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Notes enregistrées</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number">{{ $totalGrades }}</div>
        <div class="stat-note">Copies saisies</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Période active</span>
            <span class="stat-icon">🗓</span>
        </div>
        <div class="stat-number" style="font-size:20px;">{{ $activeTerm?->name ?? 'Aucune' }}</div>
        <div class="stat-note">{{ $activeTerm?->academicYear?->name ?? 'Configurez une période dans Années & périodes' }}</div>
    </div>
</div>

@if($terms->isEmpty())
    <div class="alert alert-error">
        Aucune période (trimestre/semestre) n'est encore configurée.
        <a href="{{ route('school.academic-years.index', $school->slug) }}" style="text-decoration:underline;font-weight:700;">
            Créer une année scolaire et ses périodes
        </a>
        avant d'ajouter des évaluations.
    </div>
@endif

<div class="panel">
    <div class="panel-head">
        <h2>Liste des évaluations</h2>

        <form method="GET" action="{{ route('school.assessments.index', $school->slug) }}" class="filters">
            <select name="academic_term_id">
                <option value="">Toutes les périodes</option>
                @foreach($terms as $term)
                    <option value="{{ $term->id }}" @selected(request('academic_term_id') == $term->id)>
                        {{ $term->academicYear?->name }} — {{ $term->name }}
                    </option>
                @endforeach
            </select>

            <select name="class_id">
                <option value="">Toutes les classes</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>

            <select name="type">
                <option value="">Tous les types</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected(request('type') === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="{{ route('school.assessments.index', $school->slug) }}" class="btn btn-light">Réinitialiser</a>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Évaluation</th>
                    <th>Classe & matière</th>
                    <th>Période</th>
                    <th>Date</th>
                    <th>Barème / Coef</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assessments as $assessment)
                    <tr>
                        <td>
                            <strong>{{ $assessment->title }}</strong>
                            <div class="muted">{{ $assessment->type_label }}</div>
                        </td>
                        <td>
                            <strong>{{ $assessment->schoolClass?->name ?? '—' }}</strong>
                            <div class="muted">{{ $assessment->classSubject?->subject?->name ?? '—' }}</div>
                        </td>
                        <td>
                            {{ $assessment->academicTerm?->name ?? '—' }}
                            <div class="muted">{{ $assessment->academicTerm?->academicYear?->name }}</div>
                        </td>
                        <td>{{ $assessment->assessment_date->format('d/m/Y') }}</td>
                        <td>
                            /{{ rtrim(rtrim((string) $assessment->max_score, '0'), '.') }}
                            <span class="muted">· pond. {{ rtrim(rtrim((string) $assessment->weight, '0'), '.') }}</span>
                        </td>
                        <td>
                            <span class="pill">{{ $assessment->grades_count }} saisie(s)</span>
                        </td>
                        <td>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <a href="{{ route('school.assessments.grades', [$school->slug, $assessment->id]) }}"
                                   class="btn btn-primary"
                                   style="padding:8px 12px;">
                                    Saisir les notes
                                </a>

                                <form method="POST"
                                      action="{{ route('school.assessments.destroy', [$school->slug, $assessment->id]) }}"
                                      onsubmit="return confirm('Supprimer cette évaluation et toutes ses notes ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-light" style="color:#dc2626;border:1px solid #fecaca;">
                                        Supprimer
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <h3>Aucune évaluation pour le moment</h3>
                                <p>Créez votre premier devoir ou examen pour commencer la saisie des notes sur 20.</p>
                                <a href="{{ route('school.assessments.create', $school->slug) }}" class="btn btn-primary">
                                    + Nouvelle évaluation
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $assessments->links() }}
    </div>
</div>

@endsection
