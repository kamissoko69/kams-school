@extends('school.layout')

@section('title', 'Bulletins scolaires')
@section('breadcrumb', 'Bulletins scolaires')

@section('content')

<div class="page-heading">
    <div>
        <h1>Bulletins scolaires</h1>
        <p class="subtitle">
            Calcul automatique adapté au cycle scolaire (1er cycle : moyenne simple · 2e cycle & Lycée : (m+2n)/3 avec coefficients).
        </p>
    </div>

    @if($selectedClass && $selectedTerm)
        <a href="{{ route('school.report-cards.print-class', ['school' => $school->slug, 'class_id' => $selectedClass->id, 'academic_term_id' => $selectedTerm->id]) }}"
           class="btn btn-primary" target="_blank">
            Imprimer tous les bulletins de la classe
        </a>
    @endif
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Sélection de la classe et de la période</h2>

        <form method="GET" class="filters">
            <select name="academic_term_id">
                <option value="">Toutes les périodes</option>
                @foreach($terms as $term)
                <option value="{{ $term->id }}" {{ old('academic_term_id', $selectedTerm?->id) == $term->id ? 'selected' : '' }}>
                    {{ $term->academicYear?->name }} - {{ $term->name }}
                </option>
                @endforeach
            </select>

            <select name="class_id">
                <option value="">Toutes les classes</option>
                @foreach($classes as $class)
                <option value="{{ $class->id }}" {{ old('class_id', $selectedClass?->id) == $class->id ? 'selected' : '' }}>
                    {{ $class->name }}
                </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary">Afficher les bulletins</button>
        </form>
    </div>

    @if($selectedTerm && $selectedClass)
    <div style="padding:14px 21px;background:#f8fafc;border-bottom:1px solid var(--line);font-size:12px;color:#334155;">
        <strong>Cycle appliqué :</strong> {{ $reportData['cycle_label'] }}
        &nbsp;·&nbsp;
        <strong>Formule :</strong> {{ $reportData['formula_label'] }}
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Matricule</th>
                    <th>Moyenne générale</th>
                    <th>Rang</th>
                    <th>Mention</th>
                    <th>Effectif classe</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sortedReports as $report)
                <tr>
                    <td>
                        <strong>{{ $report['student']->first_name }} {{ $report['student']->last_name }}</strong>
                        <div class="muted">{{ $report['student']->student_number ?? '—' }}</div>
                    </td>
                    <td>{{ $report['student']->student_number ?? '—' }}</td>
                    <td>
                        {{ $report['general_average'] !== null ? number_format($report['general_average'], 2, ',', ' ') : '—' }}
                    </td>
                    <td>{{ $report['rank_label'] ?? '—' }}</td>
                    <td>
                        <span class="pill">{{ $report['mention'] ?? 'Non évalué' }}</span>
                    </td>
                    <td>{{ $reportData['class_summary']['student_count'] ?? 0 }}</td>
                    <td>
                        <a href="{{ route('school.report-cards.show', ['school' => $school->slug, 'student' => $report['student']->id, 'academic_term_id' => $selectedTerm->id]) }}"
                           class="btn btn-light">Voir le bulletin</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7"><div class="empty">Aucun bulletin disponible pour cette classe et cette période.</div></td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="stats">
        <div class="stat">
            <div class="stat-top"><span>Nombre d'élèves</span><span class="stat-icon">♙</span></div>
            <div class="stat-number">{{ $reportData['class_summary']['student_count'] }}</div>
            <div class="stat-note">Élèves de la classe</div>
        </div>

        <div class="stat">
            <div class="stat-top"><span>Moyenne de classe</span><span class="stat-icon">◇</span></div>
            <div class="stat-number">{{ $reportData['class_summary']['class_average'] !== null ? number_format($reportData['class_summary']['class_average'], 2, ',', ' ') : '—' }}</div>
            <div class="stat-note">Sur {{ $reportData['class_summary']['ranked_count'] }} élèves notés</div>
        </div>

        <div class="stat">
            <div class="stat-top"><span>Moyenne la plus haute</span><span class="stat-icon">★</span></div>
            <div class="stat-number">{{ $reportData['class_summary']['highest_average'] !== null ? number_format($reportData['class_summary']['highest_average'], 2, ',', ' ') : '—' }}</div>
            <div class="stat-note">Meilleure moyenne</div>
        </div>
    </div>
@endif

</div>

@endsection