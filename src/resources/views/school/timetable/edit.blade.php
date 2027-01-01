@extends('school.layout')

@section('title', 'Modifier un créneau')
@section('breadcrumb', 'Emploi du temps / Modification')

@section('content')

<div class="page-heading">
    <div>
        <h1>Modifier un créneau — {{ $entry->schoolClass?->name }}</h1>
        <p class="subtitle">Ajustez la matière, l'enseignant, l'horaire ou la salle tout en évitant les conflits.</p>
    </div>

    <a href="{{ route('school.timetable.index', ['school' => $school->slug, 'class_id' => $entry->class_id]) }}"
       class="btn btn-light">
        ← Retour à l'emploi du temps
    </a>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Détails du créneau</h2>
    </div>

    <form method="POST" action="{{ route('school.timetable.update', [$school->slug, $entry->id]) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="field">
                <label for="class_subject_id">Matière *</label>
                <select id="class_subject_id" name="class_subject_id" required>
                    @foreach($classSubjects as $cs)
                        <option value="{{ $cs->id }}" @selected(old('class_subject_id', $entry->class_subject_id) == $cs->id)>
                            {{ $cs->subject?->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="employee_id">Enseignant</label>
                <select id="employee_id" name="employee_id">
                    <option value="">Non assigné</option>
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected(old('employee_id', $entry->employee_id) == $teacher->id)>
                            {{ $teacher->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="day_of_week">Jour *</label>
                <select id="day_of_week" name="day_of_week" required>
                    @foreach($days as $dayNum => $dayName)
                        <option value="{{ $dayNum }}" @selected(old('day_of_week', $entry->day_of_week) == $dayNum)>
                            {{ $dayName }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="room">Salle</label>
                <input
                    id="room"
                    type="text"
                    name="room"
                    value="{{ old('room', $entry->room) }}"
                    maxlength="80"
                >
            </div>

            <div class="field">
                <label for="starts_at">Heure de début *</label>
                <input
                    id="starts_at"
                    type="time"
                    name="starts_at"
                    value="{{ old('starts_at', substr((string) $entry->starts_at, 0, 5)) }}"
                    required
                >
            </div>

            <div class="field">
                <label for="ends_at">Heure de fin *</label>
                <input
                    id="ends_at"
                    type="time"
                    name="ends_at"
                    value="{{ old('ends_at', substr((string) $entry->ends_at, 0, 5)) }}"
                    required
                >
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="notes">Remarque</label>
                <input
                    id="notes"
                    type="text"
                    name="notes"
                    value="{{ old('notes', $entry->notes) }}"
                    maxlength="255"
                >
            </div>

            <div class="form-actions">
                <a href="{{ route('school.timetable.index', ['school' => $school->slug, 'class_id' => $entry->class_id]) }}"
                   class="btn btn-light">
                    Annuler
                </a>
                <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
            </div>
        </div>
    </form>
</div>

@endsection
