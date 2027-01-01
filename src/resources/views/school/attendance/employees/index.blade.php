@extends('school.layout')

@section('title', 'Présences du personnel')
@section('breadcrumb', 'Présences / Personnel')

@section('content')

<div class="page-heading">
    <div>
        <h1>Présences du personnel & enseignants</h1>
        <p class="subtitle">Suivez la ponctualité et la présence quotidienne de l'équipe éducative.</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.attendance.students.index', $school->slug) }}" class="btn btn-light">
            Appel élèves
        </a>
        <a href="{{ route('school.attendance.students.history', $school->slug) }}" class="btn btn-light">
            Historique & justifications
        </a>
        <a href="{{ route('school.attendance.employees.index', $school->slug) }}" class="btn btn-primary">
            Présences personnel
        </a>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>Présents</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number">{{ (int) ($dailyStats?->present_count ?? 0) }}</div>
        <div class="stat-note">{{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</div>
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
        <h2>Filtrer par date ou type</h2>

        <form method="GET" action="{{ route('school.attendance.employees.index', $school->slug) }}" class="filters">
            <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()">

            <select name="employee_type" onchange="this.form.submit()">
                <option value="">Tout le personnel</option>
                <option value="teacher" @selected(request('employee_type') === 'teacher')>Enseignants</option>
                <option value="administrative" @selected(request('employee_type') === 'administrative')>Administratifs</option>
                <option value="supervisor" @selected(request('employee_type') === 'supervisor')>Surveillants</option>
                <option value="other" @selected(request('employee_type') === 'other')>Autres</option>
            </select>

            <button type="submit" class="btn btn-primary">Charger</button>
        </form>
    </div>
</div>

@if($employees->isNotEmpty())
    <div class="panel">
        <div class="panel-head">
            <h2>Pointage du {{ \Carbon\Carbon::parse($date)->format('d/m/Y') }}</h2>
        </div>

        <form method="POST" action="{{ route('school.attendance.employees.store', $school->slug) }}">
            @csrf
            <input type="hidden" name="attendance_date" value="{{ $date }}">

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Membre</th>
                            <th>Fonction</th>
                            <th>Statut *</th>
                            <th>Arrivée</th>
                            <th>Départ</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($employees as $employee)
                            @php
                                $existing = $existingRecords->get($employee->id);
                                $currentStatus = old("records.{$employee->id}.status", $existing?->status ?? 'present');
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $employee->full_name }}</strong>
                                    <div class="muted">{{ $employee->employee_number }}</div>
                                </td>
                                <td>{{ $employee->position ?: $employee->employee_type }}</td>
                                <td style="min-width:170px;">
                                    <select name="records[{{ $employee->id }}][status]" required>
                                        @foreach($statuses as $key => $label)
                                            <option value="{{ $key }}" @selected($currentStatus === $key)>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td style="width:125px;">
                                    <input
                                        type="time"
                                        name="records[{{ $employee->id }}][check_in_at]"
                                        value="{{ old("records.{$employee->id}.check_in_at", $existing?->check_in_at ? substr((string) $existing->check_in_at, 0, 5) : '') }}"
                                    >
                                </td>
                                <td style="width:125px;">
                                    <input
                                        type="time"
                                        name="records[{{ $employee->id }}][check_out_at]"
                                        value="{{ old("records.{$employee->id}.check_out_at", $existing?->check_out_at ? substr((string) $existing->check_out_at, 0, 5) : '') }}"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="text"
                                        name="records[{{ $employee->id }}][notes]"
                                        value="{{ old("records.{$employee->id}.notes", $existing?->notes) }}"
                                        maxlength="255"
                                        placeholder="Observation..."
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:18px 22px;display:flex;justify-content:flex-end;border-top:1px solid var(--line);">
                <button type="submit" class="btn btn-primary">
                    Enregistrer le pointage ({{ $employees->count() }})
                </button>
            </div>
        </form>
    </div>
@else
    <div class="panel">
        <div class="empty">
            <h3>Aucun membre du personnel actif</h3>
            <p>Ajoutez d'abord des enseignants ou employés dans le module Personnel.</p>
        </div>
    </div>
@endif

@endsection
