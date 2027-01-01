@extends('school.layout')

@section('title', 'Bulletin de ' . $student->first_name . ' ' . $student->last_name)
@section('breadcrumb', 'Bulletins / ' . $student->first_name . ' ' . $student->last_name)

@section('content')

<style>
    .mali-bulletin { background: #fff; border: 1px solid #222; border-radius: 4px; padding: 28px 32px; font-family: 'Times New Roman', Georgia, serif; color: #111; margin-bottom: 22px; }
    .mb-top-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; font-size: 12.5px; line-height: 1.5; margin-bottom: 18px; flex-wrap: wrap; }
    .mb-top-right { text-align: right; }
    .mb-stars { letter-spacing: 2px; margin: 2px 0; }
    .mb-muted { color: #555; }
    .mb-school-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 20px; font-size: 13.5px; flex-wrap: wrap; }
    .mb-school-name { font-weight: 700; font-size: 15px; }
    .mb-school-right { text-align: right; line-height: 1.6; }
    .mb-small { font-size: 11px; color: #555; }
    .mb-student-title { font-size: 15.5px; margin-bottom: 16px; display: flex; flex-wrap: wrap; gap: 12px; align-items: baseline; }
    .mb-student-name { font-weight: 700; font-size: 17px; }
    .mb-matricule { font-size: 12px; color: #555; }
    .mb-underline { text-decoration: underline; }
    .mb-meta-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 12px; font-size: 13.5px; flex-wrap: wrap; }
    .mb-cycle-tag { display: inline-block; margin-left: 8px; font-size: 10.5px; color: #334155; border: 1px solid #94a3b8; padding: 2px 7px; border-radius: 4px; font-family: 'DM Sans', Arial, sans-serif; }
    .mb-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 13px; min-width: 0; }
    .mb-table th, .mb-table td { border: 1px solid #222; padding: 8px 10px; text-align: center; background: #fff; color: #111; text-transform: none; letter-spacing: 0; }
    .mb-table thead th { font-weight: 700; font-size: 12px; }
    .mb-formula-row th { font-weight: 600; font-size: 11.5px; padding: 5px 8px; }
    .mb-total-row td { font-weight: 700; }
    .mb-summary-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 18px; margin-top: 12px; font-size: 14px; flex-wrap: wrap; }
    .mb-avg-val { font-size: 16px; }
    .mb-sep { margin: 0 8px; color: #777; }
    .mb-first-avg { text-align: right; line-height: 1.5; }
    .mb-notes-row { margin-top: 16px; padding-top: 10px; border-top: 1px dashed #aaa; font-size: 12.5px; line-height: 1.6; }
    .mb-signatures { display: flex; justify-content: space-between; gap: 40px; margin-top: 34px; font-size: 13px; text-align: center; }
    .mb-sign-box { flex: 1; }
    .mb-sign-name { font-size: 12px; margin-top: 4px; color: #333; }
    .mb-sign-line { border-top: 1px solid #333; margin-top: 42px; padding-top: 6px; font-size: 11.5px; color: #444; }
    .mb-footer-note { margin-top: 16px; text-align: center; font-size: 11px; color: #555; font-style: italic; }
</style>

<div class="page-heading">
    <div>
        <h1>Bulletin scolaire</h1>
        <p class="subtitle">{{ $classReport['cycle_label'] }} · {{ $classReport['formula_label'] }}</p>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('school.report-cards.index', ['school' => $school->slug, 'class_id' => $student->schoolClass?->id, 'academic_term_id' => $term->id]) }}" class="btn btn-light">← Retour aux bulletins</a>
        <a href="{{ route('school.report-cards.print-one', ['school' => $school->slug, 'student' => $student->id, 'academic_term_id' => $term->id]) }}"
           class="btn btn-primary" target="_blank">
            Imprimer ce bulletin
        </a>
    </div>
</div>

<div class="table-wrap">
    @include('school.report-cards.partials.mali-bulletin', [
        'school' => $school,
        'term' => $term,
        'classReport' => $classReport,
        'report' => $report,
        'schoolSettings' => $schoolSettings ?? [],
    ])
</div>

@php
    $currentRole = request()->attributes->get('school_role') ?? auth()->user()?->roleInSchool($school);
@endphp
@if(in_array($currentRole, \App\Support\SchoolRole::GRADE_MANAGERS, true))
<div class="panel">
    <div class="panel-head">
        <h2>Saisir / modifier l'appréciation du bulletin</h2>
    </div>
    <form method="POST" action="{{ route('school.report-cards.remark', [$school->slug, $student->id]) }}">
        @csrf
        <input type="hidden" name="academic_term_id" value="{{ $term->id }}">
        <div class="form-grid">
            <div class="field">
                <label for="conduct">Conduite</label>
                <input id="conduct" type="text" name="conduct" maxlength="80"
                       value="{{ old('conduct', $report['remark']?->conduct) }}"
                       placeholder="Ex. Bien / Très bonne conduite">
            </div>
            <div class="field">
                <label for="decision">Décision du conseil</label>
                <input id="decision" type="text" name="decision" maxlength="120"
                       value="{{ old('decision', $report['remark']?->decision) }}"
                       placeholder="Ex. Tableau d'honneur">
            </div>
            <div class="field" style="grid-column:1 / -1;">
                <label for="general_appreciation">Appréciation générale</label>
                <textarea id="general_appreciation" name="general_appreciation" rows="3" maxlength="500">{{ old('general_appreciation', $report['remark']?->general_appreciation) }}</textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Enregistrer l'appréciation</button>
            </div>
        </div>
    </form>
</div>
@endif

@endsection
