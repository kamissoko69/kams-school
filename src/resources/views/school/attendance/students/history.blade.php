@extends('school.layout')

@section('title', 'Historique des présences')
@section('breadcrumb', 'Présences / Historique')

@section('content')

@php
    $schoolRole = request()->attributes->get('school_role') ?? auth()->user()?->roleInSchool($school);
    $canManageEmployeeAttendance = in_array($schoolRole, \App\Support\SchoolRole::EMPLOYEE_ATTENDANCE_MANAGERS, true);
@endphp

<div class="page-heading">
    <div>
        <h1>Historique des présences & absences</h1>
        <p class="subtitle">Consultez les absences et retards enregistrés et justifiez les absences si nécessaire.</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.attendance.students.index', $school->slug) }}" class="btn btn-light">
            Appel élèves
        </a>
        <a href="{{ route('school.attendance.students.history', $school->slug) }}" class="btn btn-primary">
            Historique & justifications
        </a>
        @if($canManageEmployeeAttendance)
            <a href="{{ route('school.attendance.employees.index', $school->slug) }}" class="btn btn-light">
                Présences personnel
            </a>
        @endif
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Registre</h2>

        <form method="GET" action="{{ route('school.attendance.students.history', $school->slug) }}" class="filters">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Nom ou matricule...">

            <select name="class_id">
                <option value="">Toutes les classes</option>
                @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(request('class_id') == $class->id)>
                        {{ $class->name }}
                    </option>
                @endforeach
            </select>

            <select name="status">
                <option value="">Tous les statuts</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <input type="date" name="date_from" value="{{ request('date_from') }}" style="width:150px;">
            <input type="date" name="date_to" value="{{ request('date_to') }}" style="width:150px;">

            <button type="submit" class="btn btn-primary">Filtrer</button>
            <a href="{{ route('school.attendance.students.history', $school->slug) }}" class="btn btn-light">Réinitialiser</a>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Élève</th>
                    <th>Classe</th>
                    <th>Séance</th>
                    <th>Statut</th>
                    <th>Motif / Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendances as $record)
                    <tr>
                        <td>{{ $record->attendance_date->format('d/m/Y') }}</td>
                        <td>
                            <strong>{{ $record->student?->first_name }} {{ $record->student?->last_name }}</strong>
                            <div class="muted">{{ $record->student?->student_number }}</div>
                        </td>
                        <td>{{ $record->schoolClass?->name ?? '—' }}</td>
                        <td>
                            @if($record->timetableEntry)
                                {{ $record->timetableEntry->formatted_time_range }} · {{ $record->timetableEntry->classSubject?->subject?->name }}
                            @else
                                Appel journalier
                            @endif
                        </td>
                        <td>
                            @php
                                $pillStyle = match ($record->status) {
                                    'absent' => 'background:#fee2e2;color:#991b1b;',
                                    'late' => 'background:#fef3c7;color:#92400e;',
                                    'excused' => 'background:#e0f2fe;color:#075985;',
                                    default => '',
                                };
                            @endphp
                            <span class="pill" style="{{ $pillStyle }}">
                                {{ $record->status_label }}
                                @if($record->status === 'late' && $record->minutes_late)
                                    ({{ $record->minutes_late }} min)
                                @endif
                            </span>
                        </td>
                        <td>
                            @if($record->reason)
                                <div style="margin-bottom:6px;">{{ $record->reason }}</div>
                            @endif

                            @if($record->status === 'absent')
                                <form method="POST"
                                      action="{{ route('school.attendance.students.justify', [$school->slug, $record->id]) }}"
                                      style="display:flex;gap:6px;flex-wrap:wrap;">
                                    @csrf
                                    @method('PATCH')
                                    <input
                                        type="text"
                                        name="reason"
                                        placeholder="Motif de justification..."
                                        required
                                        style="width:190px;padding:7px 10px;"
                                    >
                                    <button type="submit" class="btn btn-light" style="padding:7px 10px;">
                                        Justifier
                                    </button>
                                </form>
                            @elseif(!$record->reason)
                                <span class="muted">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <h3>Aucun enregistrement trouvé</h3>
                                <p>Aucune présence ou absence ne correspond à ces critères.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $attendances->links() }}
    </div>
</div>

@endsection
