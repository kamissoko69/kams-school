@extends('school.layout')

@section('title', 'Saisie des notes')
@section('breadcrumb', 'Notes & examens / Saisie')

@section('content')

@php
    $maxLabel = rtrim(rtrim((string) $assessment->max_score, '0'), '.');
@endphp

<div class="page-heading">
    <div>
        <h1>{{ $assessment->title }}</h1>
        <p class="subtitle">
            {{ $assessment->schoolClass?->name }} · {{ $assessment->classSubject?->subject?->name }}
            · {{ $assessment->academicTerm?->name }} ({{ $assessment->assessment_date->format('d/m/Y') }})
            · Barème /{{ $maxLabel }}
        </p>
    </div>

    <a href="{{ route('school.assessments.index', $school->slug) }}" class="btn btn-light">
        ← Retour aux évaluations
    </a>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>Copies notées</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number">{{ $gradedCount }} / {{ $students->count() }}</div>
        <div class="stat-note">Élèves évalués</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Moyenne de la classe</span>
            <span class="stat-icon">✎</span>
        </div>
        <div class="stat-number">
            {{ $averageRaw !== null ? number_format($averageRaw, 2, ',', ' ') . ' / ' . $maxLabel : '—' }}
        </div>
        <div class="stat-note">Calculée sur les notes saisies</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Absents à l'épreuve</span>
            <span class="stat-icon">!</span>
        </div>
        <div class="stat-number">{{ $absentCount }}</div>
        <div class="stat-note">Non comptés dans la moyenne</div>
    </div>
</div>

@if($students->isNotEmpty())
    <div class="panel">
        <div class="panel-head">
            <h2>Grille de saisie (/{{ $maxLabel }})</h2>
            <span class="muted" style="font-size:12px;">Cochez « Absent » pour un élève absent le jour de l'épreuve.</span>
        </div>

        <form method="POST" action="{{ route('school.assessments.grades.save', [$school->slug, $assessment->id]) }}">
            @csrf

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Élève</th>
                            <th>Matricule</th>
                            <th>Note (/{{ $maxLabel }})</th>
                            <th>Absent</th>
                            <th>Appréciation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php
                                $grade = $existingGrades->get($student->id);
                                $isAbsent = (bool) old("scores.{$student->id}.is_absent", $grade?->is_absent ?? false);
                                $scoreValue = old("scores.{$student->id}.score", $grade?->score !== null ? rtrim(rtrim((string) $grade->score, '0'), '.') : '');
                                if ($scoreValue === '' && $grade?->score !== null && (float) $grade->score === 0.0) {
                                    $scoreValue = '0';
                                }
                            @endphp
                            <tr>
                                <td>
                                    <div class="student-cell">
                                        <div class="student-initial">
                                            {{ mb_strtoupper(mb_substr($student->first_name, 0, 1) . mb_substr($student->last_name, 0, 1)) }}
                                        </div>
                                        <div>{{ $student->first_name }} {{ $student->last_name }}</div>
                                    </div>
                                </td>
                                <td>{{ $student->student_number }}</td>
                                <td style="width:160px;">
                                    <input
                                        type="number"
                                        class="grade-score-input"
                                        name="scores[{{ $student->id }}][score]"
                                        value="{{ $isAbsent ? '' : $scoreValue }}"
                                        min="0"
                                        max="{{ $assessment->max_score }}"
                                        step="0.25"
                                        placeholder="0 - {{ $maxLabel }}"
                                        {{ $isAbsent ? 'disabled' : '' }}
                                    >
                                </td>
                                <td style="width:110px;">
                                    <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                                        <input
                                            type="checkbox"
                                            class="grade-absent-toggle"
                                            name="scores[{{ $student->id }}][is_absent]"
                                            value="1"
                                            style="width:auto;"
                                            @checked($isAbsent)
                                        >
                                        Absent
                                    </label>
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="scores[{{ $student->id }}][appreciation]"
                                        value="{{ old("scores.{$student->id}.appreciation", $grade?->appreciation) }}"
                                        maxlength="255"
                                        placeholder="Ex : Très bien, À encourager..."
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:18px 22px;display:flex;justify-content:flex-end;border-top:1px solid var(--line);">
                <button type="submit" class="btn btn-primary">
                    Enregistrer toutes les notes
                </button>
            </div>
        </form>
    </div>

    <script>
    document.querySelectorAll('.grade-absent-toggle').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            const row = this.closest('tr');
            const scoreInput = row.querySelector('.grade-score-input');
            if (this.checked) {
                scoreInput.value = '';
                scoreInput.disabled = true;
            } else {
                scoreInput.disabled = false;
                scoreInput.focus();
            }
        });
    });
    </script>
@else
    <div class="panel">
        <div class="empty">
            <h3>Aucun élève actif dans cette classe</h3>
            <p>Inscrivez ou affectez des élèves dans {{ $assessment->schoolClass?->name }} pour saisir leurs notes.</p>
        </div>
    </div>
@endif

@endsection
