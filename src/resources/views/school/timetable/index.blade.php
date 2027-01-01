@extends('school.layout')

@section('title', 'Emploi du temps')
@section('breadcrumb', 'Emploi du temps')

@section('content')

@php
    $schoolRole = request()->attributes->get('school_role') ?? auth()->user()?->roleInSchool($school);
    $canManage = in_array($schoolRole, \App\Support\SchoolRole::MANAGEMENT, true);
@endphp

<style>
    .timetable-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-top: 20px;
    }

    .day-column {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 14px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .day-head {
        background: #fafbfc;
        border-bottom: 1px solid var(--line);
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-weight: 800;
        font-size: 13px;
    }

    .day-body {
        padding: 14px;
        display: flex;
        flex-direction: column;
        gap: 10px;
        min-height: 120px;
    }

    .slot-card {
        border: 1px solid #e7ebf2;
        border-left: 4px solid var(--primary);
        border-radius: 10px;
        padding: 12px;
        background: #fcfdff;
    }

    .slot-time {
        font-size: 11px;
        font-weight: 800;
        color: var(--primary);
        margin-bottom: 4px;
    }

    .slot-subject {
        font-size: 14px;
        font-weight: 800;
        margin-bottom: 4px;
    }

    .slot-meta {
        font-size: 12px;
        color: #5c667a;
        line-height: 1.5;
    }

    .slot-actions {
        display: flex;
        gap: 6px;
        margin-top: 10px;
        padding-top: 8px;
        border-top: 1px solid #eef1f6;
    }

    @media(max-width: 1100px) {
        .timetable-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media(max-width: 700px) {
        .timetable-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-heading">
    <div>
        <h1>Emploi du temps</h1>
        <p class="subtitle">Consultez et organisez les créneaux hebdomadaires sans chevauchement de classe, d'enseignant ou de salle.</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.timetable.index', ['school' => $school->slug, 'view' => 'class']) }}"
           class="btn {{ $viewMode === 'class' ? 'btn-primary' : 'btn-light' }}">
            Vue par classe
        </a>
        <a href="{{ route('school.timetable.index', ['school' => $school->slug, 'view' => 'teacher']) }}"
           class="btn {{ $viewMode === 'teacher' ? 'btn-primary' : 'btn-light' }}">
            Vue par enseignant
        </a>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>{{ $viewMode === 'teacher' ? 'Enseignant affiché' : 'Classe affichée' }}</span>
            <span class="stat-icon">◫</span>
        </div>
        <div class="stat-number" style="font-size:21px;">
            @if($viewMode === 'teacher')
                {{ $selectedTeacher?->full_name ?? 'Aucun' }}
            @else
                {{ $selectedClass?->name ?? 'Aucune' }}
            @endif
        </div>
        <div class="stat-note">
            {{ $viewMode === 'teacher' ? ($selectedTeacher?->specialty ?: 'Planning hebdomadaire') : ($selectedClass?->academic_year ?? 'Créez d’abord une classe') }}
        </div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Séances planifiées</span>
            <span class="stat-icon">◷</span>
        </div>
        <div class="stat-number">{{ $totalSlots }}</div>
        <div class="stat-note">Du lundi au samedi</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Volume hebdomadaire</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number">{{ $totalHoursFormatted }}</div>
        <div class="stat-note">Heures de cours programmées</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Sélection</h2>

        <form method="GET" action="{{ route('school.timetable.index', $school->slug) }}" class="filters">
            <input type="hidden" name="view" value="{{ $viewMode }}">

            @if($viewMode === 'teacher')
                <select name="employee_id" onchange="this.form.submit()">
                    @forelse($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected($selectedTeacher?->id === $teacher->id)>
                            {{ $teacher->full_name }}
                        </option>
                    @empty
                        <option value="">Aucun enseignant actif</option>
                    @endforelse
                </select>
            @else
                <select name="class_id" onchange="this.form.submit()">
                    @forelse($classes as $class)
                        <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>
                            {{ $class->name }} ({{ $class->academic_year }})
                        </option>
                    @empty
                        <option value="">Aucune classe active</option>
                    @endforelse
                </select>
            @endif

            <button type="submit" class="btn btn-primary">Afficher</button>
        </form>
    </div>
</div>

@if($canManage && $viewMode === 'class' && $selectedClass)
    <div class="panel" style="margin-top:20px;">
        <div class="panel-head">
            <h2>Ajouter un créneau pour {{ $selectedClass->name }}</h2>
        </div>

        @if($classSubjects->isEmpty())
            <div style="padding:20px;">
                <p class="muted" style="margin:0 0 12px;">
                    Aucune matière n'est encore affectée à cette classe. Affectez d'abord une matière dans le module Matières.
                </p>
                <a href="{{ route('school.subjects.index', $school->slug) }}" class="btn btn-primary">
                    Gérer les matières
                </a>
            </div>
        @else
            <form method="POST" action="{{ route('school.timetable.store', $school->slug) }}">
                @csrf
                <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">

                <div class="form-grid">
                    <div class="field">
                        <label for="class_subject_id">Matière de la classe *</label>
                        <select id="class_subject_id" name="class_subject_id" required>
                            <option value="">Choisir une matière</option>
                            @foreach($classSubjects as $cs)
                                @php
                                    $teacherNames = $cs->teacherAssignments
                                        ->map(fn($a) => $a->teacher?->full_name)
                                        ->filter()
                                        ->implode(', ');
                                @endphp
                                <option value="{{ $cs->id }}" @selected(old('class_subject_id') == $cs->id)>
                                    {{ $cs->subject?->name }}
                                    @if($teacherNames)
                                        ({{ $teacherNames }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="employee_id">Enseignant</label>
                        <select id="employee_id" name="employee_id">
                            <option value="">Auto (si un seul prof affecté) / Non défini</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}" @selected(old('employee_id') == $teacher->id)>
                                    {{ $teacher->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="day_of_week">Jour *</label>
                        <select id="day_of_week" name="day_of_week" required>
                            @foreach($days as $dayNum => $dayName)
                                <option value="{{ $dayNum }}" @selected(old('day_of_week', 1) == $dayNum)>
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
                            value="{{ old('room') }}"
                            placeholder="Ex : Salle 4"
                            maxlength="80"
                        >
                    </div>

                    <div class="field">
                        <label for="starts_at">Heure de début *</label>
                        <input
                            id="starts_at"
                            type="time"
                            name="starts_at"
                            value="{{ old('starts_at', '08:00') }}"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="ends_at">Heure de fin *</label>
                        <input
                            id="ends_at"
                            type="time"
                            name="ends_at"
                            value="{{ old('ends_at', '10:00') }}"
                            required
                        >
                    </div>

                    <div class="field" style="grid-column: 1 / -1;">
                        <label for="notes">Remarque (optionnel)</label>
                        <input
                            id="notes"
                            type="text"
                            name="notes"
                            value="{{ old('notes') }}"
                            placeholder="Ex : Travaux pratiques / Demi-groupe"
                            maxlength="255"
                        >
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">+ Ajouter le créneau</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endif

@if(($viewMode === 'class' && $selectedClass) || ($viewMode === 'teacher' && $selectedTeacher))
    <div class="timetable-grid">
        @foreach($days as $dayNum => $dayName)
            @php $daySlots = $entriesByDay[$dayNum] ?? collect(); @endphp

            <div class="day-column">
                <div class="day-head">
                    <span>{{ $dayName }}</span>
                    <span class="muted" style="font-size:11px;">{{ $daySlots->count() }} cours</span>
                </div>

                <div class="day-body">
                    @forelse($daySlots as $slot)
                        <div class="slot-card">
                            <div class="slot-time">{{ $slot->formatted_time_range }}</div>
                            <div class="slot-subject">{{ $slot->classSubject?->subject?->name ?? 'Matière' }}</div>

                            <div class="slot-meta">
                                @if($viewMode === 'teacher')
                                    <div>Classe : <strong>{{ $slot->schoolClass?->name ?? '—' }}</strong></div>
                                @else
                                    <div>Prof : <strong>{{ $slot->teacher?->full_name ?? 'Non assigné' }}</strong></div>
                                @endif

                                @if($slot->room)
                                    <div>Salle : {{ $slot->room }}</div>
                                @endif

                                @if($slot->notes)
                                    <div class="muted">{{ $slot->notes }}</div>
                                @endif
                            </div>

                            @if($canManage)
                                <div class="slot-actions">
                                    <a href="{{ route('school.timetable.edit', [$school->slug, $slot->id]) }}"
                                       class="btn btn-light"
                                       style="padding:6px 10px;font-size:11px;">
                                        Modifier
                                    </a>

                                    <form method="POST"
                                          action="{{ route('school.timetable.destroy', [$school->slug, $slot->id]) }}"
                                          onsubmit="return confirm('Retirer ce créneau de l’emploi du temps ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-light"
                                                style="padding:6px 10px;font-size:11px;color:#dc2626;">
                                            Supprimer
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="muted" style="font-size:12px;text-align:center;margin:auto 0;">
                            Aucun cours programmé
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
@else
    <div class="panel" style="margin-top:20px;">
        <div class="empty">
            <h3>Aucune donnée disponible</h3>
            <p>Créez d'abord une classe et des matières affectées pour construire votre emploi du temps.</p>
        </div>
    </div>
@endif

@endsection
