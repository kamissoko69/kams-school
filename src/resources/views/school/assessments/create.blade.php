@extends('school.layout')

@section('title', 'Nouvelle évaluation')
@section('breadcrumb', 'Notes & examens / Création')

@section('content')

<div class="page-heading">
    <div>
        <h1>Nouvelle évaluation</h1>
        <p class="subtitle">Définissez l'évaluation puis passez directement à la saisie des notes sur 20.</p>
    </div>

    <a href="{{ route('school.assessments.index', $school->slug) }}" class="btn btn-light">
        ← Retour aux évaluations
    </a>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Paramètres de l'évaluation</h2>
    </div>

    <form method="POST" action="{{ route('school.assessments.store', $school->slug) }}">
        @csrf

        <div class="form-grid">
            <div class="field">
                <label for="academic_term_id">Période scolaire *</label>
                <select id="academic_term_id" name="academic_term_id" required>
                    <option value="">Choisir une période</option>
                    @foreach($terms as $term)
                        <option value="{{ $term->id }}"
                                @selected(old('academic_term_id', $terms->firstWhere('is_current', true)?->id) == $term->id)>
                            {{ $term->academicYear?->name }} — {{ $term->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="type">Type d'évaluation *</label>
                <select id="type" name="type" required>
                    @foreach($types as $key => $label)
                        <option value="{{ $key }}" @selected(old('type', 'homework') === $key)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="class_id">Classe *</label>
                <select id="class_id" name="class_id" required>
                    <option value="">Choisir une classe</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected(old('class_id', $selectedClassId) == $class->id)>
                            {{ $class->name }} ({{ $class->academic_year }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="class_subject_id">Matière de la classe *</label>
                <select id="class_subject_id" name="class_subject_id" required>
                    <option value="">Choisir une matière</option>
                    @foreach($classes as $class)
                        @foreach($class->classSubjects as $cs)
                            <option value="{{ $cs->id }}"
                                    data-class-id="{{ $class->id }}"
                                    @selected(old('class_subject_id') == $cs->id)>
                                {{ $class->name }} — {{ $cs->subject?->name }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
                <small>Seules les matières affectées à la classe choisie peuvent être sélectionnées.</small>
            </div>

            <div class="field">
                <label for="title">Intitulé *</label>
                <input
                    id="title"
                    type="text"
                    name="title"
                    value="{{ old('title') }}"
                    placeholder="Ex : Devoir n°1 / Composition du 1er trimestre"
                    maxlength="150"
                    required
                >
            </div>

            <div class="field">
                <label for="assessment_date">Date de l'évaluation *</label>
                <input
                    id="assessment_date"
                    type="date"
                    name="assessment_date"
                    value="{{ old('assessment_date', now()->toDateString()) }}"
                    required
                >
            </div>

            <div class="field">
                <label for="max_score">Barème (sur) *</label>
                <input
                    id="max_score"
                    type="number"
                    name="max_score"
                    value="{{ old('max_score', '20') }}"
                    min="1"
                    max="1000"
                    step="0.5"
                    required
                >
                <small>Par défaut : sur 20.</small>
            </div>

            <div class="field">
                <label for="weight">Pondération dans la matière *</label>
                <input
                    id="weight"
                    type="number"
                    name="weight"
                    value="{{ old('weight', '1') }}"
                    min="0.1"
                    max="20"
                    step="0.1"
                    required
                >
                <small>Ex : Devoir = 1, Composition = 2.</small>
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="notes">Consigne / Observation</label>
                <input
                    id="notes"
                    type="text"
                    name="notes"
                    value="{{ old('notes') }}"
                    maxlength="255"
                    placeholder="Optionnel..."
                >
            </div>

            <div class="form-actions">
                <a href="{{ route('school.assessments.index', $school->slug) }}" class="btn btn-light">Annuler</a>
                <button type="submit" class="btn btn-primary">Créer et saisir les notes →</button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const classSelect = document.getElementById('class_id');
    const subjectSelect = document.getElementById('class_subject_id');
    const options = Array.from(subjectSelect.querySelectorAll('option[data-class-id]'));

    function filterSubjects() {
        const selectedClass = classSelect.value;
        options.forEach(opt => {
            const match = !selectedClass || opt.dataset.classId === selectedClass;
            opt.hidden = !match;
            opt.disabled = !match;
        });

        const currentOption = subjectSelect.selectedOptions[0];
        if (currentOption && currentOption.dataset.classId && currentOption.dataset.classId !== selectedClass) {
            subjectSelect.value = '';
        }
    }

    classSelect.addEventListener('change', filterSubjects);
    filterSubjects();
});
</script>

@endsection
