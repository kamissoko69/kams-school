@extends('school.layout')

@section('title', 'Présences des élèves')
@section('breadcrumb', 'Présences / Élèves')

@section('content')

@php
    $schoolRole = request()->attributes->get('school_role') ?? auth()->user()?->roleInSchool($school);
    $canManageEmployeeAttendance = in_array($schoolRole, \App\Support\SchoolRole::EMPLOYEE_ATTENDANCE_MANAGERS, true);
@endphp

<div class="page-heading">
    <div>
        <h1>Appel & présences des élèves</h1>
        <p class="subtitle">Enregistrez l'appel du jour ou par créneau de l'emploi du temps.</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.attendance.students.index', $school->slug) }}" class="btn btn-primary">
            Appel élèves
        </a>
        <a href="{{ route('school.attendance.students.history', $school->slug) }}" class="btn btn-light">
            Historique & justifications
        </a>
        @if($canManageEmployeeAttendance)
            <a href="{{ route('school.attendance.employees.index', $school->slug) }}" class="btn btn-light">
                Présences personnel
            </a>
        @endif
    </div>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>Présents ({{ \Carbon\Carbon::parse($date)->format('d/m/Y') }})</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number">{{ (int) ($dailyStats?->present_count ?? 0) }}</div>
        <div class="stat-note">Sur l'ensemble de l'école</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Absents / Justifiés</span>
            <span class="stat-icon">!</span>
        </div>
        <div class="stat-number">
            {{ (int) ($dailyStats?->absent_count ?? 0) }}
            <span class="muted" style="font-size:16px;">({{ (int) ($dailyStats?->excused_count ?? 0) }} just.)</span>
        </div>
        <div class="stat-note">Total du jour</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Retards</span>
            <span class="stat-icon">◷</span>
        </div>
        <div class="stat-number">{{ (int) ($dailyStats?->late_count ?? 0) }}</div>
        <div class="stat-note">Total du jour</div>
    </div>
</div>

<div class="panel" style="margin-bottom:20px;">
    <div class="panel-head">
        <h2>Paramètres de l'appel</h2>

        <form method="GET" action="{{ route('school.attendance.students.index', $school->slug) }}" class="filters">
            <select name="class_id" onchange="this.form.submit()">
                @forelse($classes as $class)
                    <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>
                        {{ $class->name }}
                    </option>
                @empty
                    <option value="">Aucune classe active</option>
                @endforelse
            </select>

            <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()">

            <select name="timetable_entry_id" onchange="this.form.submit()">
                <option value="">Appel journalier (toute la journée)</option>
                @foreach($timetableSlots as $slot)
                    <option value="{{ $slot->id }}" @selected($selectedSlot?->id === $slot->id)>
                        {{ $slot->formatted_time_range }} — {{ $slot->classSubject?->subject?->name }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary">Charger</button>
        </form>
    </div>
</div>

@if($selectedClass && $students->isNotEmpty())
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>
                    Feuille d'appel — {{ $selectedClass->name }}
                    @if($selectedSlot)
                        <span class="pill" style="margin-left:8px;">
                            {{ $selectedSlot->formatted_time_range }} · {{ $selectedSlot->classSubject?->subject?->name }}
                        </span>
                    @else
                        <span class="pill" style="margin-left:8px;background:#eef2ff;color:#3730a3;">
                            Appel journalier
                        </span>
                    @endif
                </h2>
            </div>
        </div>

        <form method="POST" action="{{ route('school.attendance.students.store', $school->slug) }}">
            @csrf
            <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
            <input type="hidden" name="attendance_date" value="{{ $date }}">
            <input type="hidden" name="timetable_entry_id" value="{{ $selectedSlot?->id }}">

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Élève</th>
                            <th>Matricule</th>
                            <th>Statut *</th>
                            <th>Retard (min)</th>
                            <th>Motif / Observation</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            @php
                                $existing = $existingRecords->get($student->id);
                                $currentStatus = old("records.{$student->id}.status", $existing?->status ?? 'present');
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
                                <td style="min-width:170px;">
                                    <select name="records[{{ $student->id }}][status]" required>
                                        @foreach($statuses as $key => $label)
                                            <option value="{{ $key }}" @selected($currentStatus === $key)>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="width:120px;">
                                    <input
                                        type="number"
                                        name="records[{{ $student->id }}][minutes_late]"
                                        value="{{ old("records.{$student->id}.minutes_late", $existing?->minutes_late) }}"
                                        min="1"
                                        max="600"
                                        placeholder="Min"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="records[{{ $student->id }}][reason]"
                                        value="{{ old("records.{$student->id}.reason", $existing?->reason) }}"
                                        maxlength="255"
                                        placeholder="Motif éventuel..."
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:18px 22px;display:flex;justify-content:flex-end;border-top:1px solid var(--line);">
                <button type="submit" class="btn btn-primary">
                    Enregistrer l'appel ({{ $students->count() }} élèves)
                </button>
            </div>
        </form>
    </div>
@else
    <div class="panel">
        <div class="empty">
            <h3>Aucun élève à afficher</h3>
            <p>Sélectionnez une classe active contenant des élèves inscrits pour démarrer l'appel.</p>
        </div>
    </div>
@endif

@endsection
