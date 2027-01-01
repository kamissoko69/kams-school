
@extends('school.layout')

@section('title', 'Modifier une matière')
@section('breadcrumb', 'Matières / Modification')

@section('content')

<div class="page-heading">
    <div>
        <h1>Modifier : {{ $subject->name }}</h1>
        <p class="subtitle">Gérez les informations, les classes et les enseignants de cette matière.</p>
    </div>

    <a href="{{ route('school.subjects.index', $school->slug) }}" class="btn btn-light">
        ← Retour aux matières
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Une erreur est survenue :</strong>
        <ul style="margin:8px 0 0 18px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- INFORMATIONS GENERALES --}}

<div class="panel">
    <div class="section-title">Informations générales</div>

    <form method="POST" action="{{ route('school.subjects.update', [$school->slug, $subject->id]) }}">
        @csrf
        @method('PUT')

        <div class="form-grid">

            <div class="field">
                <label for="name">Nom de la matière *</label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $subject->name) }}"
                    maxlength="150"
                    required
                >
            </div>

            <div class="field">
                <label for="code">Code</label>
                <input
                    id="code"
                    type="text"
                    name="code"
                    value="{{ old('code', $subject->code) }}"
                    maxlength="30"
                    placeholder="Exemple : MATH"
                >
            </div>

            <div class="field" style="grid-column:1 / -1;">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    maxlength="2000"
                >{{ old('description', $subject->description) }}</textarea>
            </div>

            <div class="field">
                <label for="status">Statut *</label>
                <select id="status" name="status" required>
                    <option value="active" {{ old('status', $subject->status) === 'active' ? 'selected' : '' }}>
                        Active
                    </option>
                    <option value="inactive" {{ old('status', $subject->status) === 'inactive' ? 'selected' : '' }}>
                        Inactive
                    </option>
                </select>
            </div>

        </div>

        <div class="form-actions" style="margin-top:20px;">
            <button type="submit" class="btn btn-primary">
                Enregistrer les modifications
            </button>
        </div>
    </form>
</div>

{{-- AFFECTATION AUX CLASSES --}}

<div class="panel" style="margin-top:24px;">

    <div class="section-title">Classes associées</div>

    <p class="subtitle" style="margin-bottom:20px;">
        Affectez cette matière aux classes et définissez son coefficient et son volume horaire.
    </p>

    @forelse($subject->classSubjects as $classSubject)

        <div style="border:1px solid #e5e7eb;border-radius:12px;padding:18px;margin-bottom:18px;">

            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px;">

                <div>
                    <h3 style="margin:0;">
                        {{ $classSubject->schoolClass?->name ?? 'Classe introuvable' }}
                    </h3>

                    <span class="muted" style="font-size:13px;">
                        {{ $classSubject->schoolClass?->level ?? '' }}
                    </span>
                </div>

                @if($classSubject->status === 'active')
                    <span class="pill" style="background:#dcfce7;color:#166534;">Active</span>
                @else
                    <span class="pill" style="background:#fee2e2;color:#991b1b;">Inactive</span>
                @endif

            </div>

            {{-- MODIFICATION DE L'AFFECTATION --}}

            <form method="POST"
                  action="{{ route('school.class-subjects.update', [$school->slug, $classSubject->id]) }}">

                @csrf
                @method('PUT')

                <div class="form-grid">

                    <div class="field">
                        <label>Coefficient *</label>
                        <input
                            type="number"
                            name="coefficient"
                            value="{{ $classSubject->coefficient }}"
                            min="0.01"
                            max="999.99"
                            step="0.01"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Heures par semaine *</label>
                        <input
                            type="number"
                            name="weekly_hours"
                            value="{{ $classSubject->weekly_hours }}"
                            min="1"
                            max="60"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Statut *</label>
                        <select name="status" required>
                            <option value="active" {{ $classSubject->status === 'active' ? 'selected' : '' }}>
                                Active
                            </option>
                            <option value="inactive" {{ $classSubject->status === 'inactive' ? 'selected' : '' }}>
                                Inactive
                            </option>
                        </select>
                    </div>

                </div>

                <div class="form-actions" style="margin-top:15px;">
                    <button type="submit" class="btn btn-primary">
                        Enregistrer l'affectation
                    </button>
                </div>

            </form>

            <div style="border-top:1px solid #e5e7eb;margin-top:20px;padding-top:18px;">

                {{-- ENSEIGNANTS DE CETTE MATIERE --}}

                <h4 style="margin:0 0 14px;">Enseignants affectés</h4>

                @forelse($classSubject->teacherAssignments as $teacherAssignment)

                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:#f9fafb;padding:12px;border-radius:9px;margin-bottom:12px;">

                        <div style="font-weight:600;">
                            {{ $teacherAssignment->teacher
                                ? $teacherAssignment->teacher->first_name . ' ' . $teacherAssignment->teacher->last_name
                                : 'Enseignant indisponible' }}
                        </div>

                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">

                            @if($teachers->isNotEmpty())

                                <form method="POST"
                                      action="{{ route('school.subject-teacher-assignments.update', [$school->slug, $teacherAssignment->id]) }}"
                                      style="display:flex;gap:8px;flex-wrap:wrap;">

                                    @csrf
                                    @method('PUT')

                                    <select name="employee_id" required>
                                        @foreach($teachers as $teacher)
                                            <option
                                                value="{{ $teacher->id }}"
                                                {{ $teacherAssignment->employee_id == $teacher->id ? 'selected' : '' }}
                                            >
                                                {{ $teacher->first_name }} {{ $teacher->last_name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <button type="submit" class="btn btn-light">
                                        Remplacer
                                    </button>

                                </form>

                            @endif

                            <form method="POST"
                                  action="{{ route('school.subject-teacher-assignments.destroy', [$school->slug, $teacherAssignment->id]) }}"
                                  onsubmit="return confirm('Retirer cet enseignant de cette matière ?')">

                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-light" style="color:#dc2626;">
                                    Retirer
                                </button>

                            </form>

                        </div>
                    </div>

                @empty

                    <p class="muted">Aucun enseignant affecté à cette classe pour cette matière.</p>

                @endforelse

                {{-- AJOUTER UN ENSEIGNANT --}}

                @if($teachers->isNotEmpty())

                    <form method="POST"
                          action="{{ route('school.class-subjects.teachers.store', [$school->slug, $classSubject->id]) }}"
                          style="display:flex;gap:10px;align-items:end;flex-wrap:wrap;margin-top:16px;">

                        @csrf

                        <div class="field" style="flex:1;min-width:220px;">
                            <label>Ajouter un enseignant</label>

                            <select name="employee_id" required>
                                <option value="">Choisir un enseignant</option>

                                @foreach($teachers as $teacher)
                                    @unless($classSubject->teacherAssignments->contains('employee_id', $teacher->id))
                                        <option value="{{ $teacher->id }}">
                                            {{ $teacher->first_name }} {{ $teacher->last_name }}
                                        </option>
                                    @endunless
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            + Affecter
                        </button>

                    </form>

                @else

                    <p class="muted" style="margin-top:14px;">
                        Aucun enseignant actif n'est disponible. Ajoutez d'abord un enseignant dans le module Personnel.
                    </p>

                @endif

            </div>

            {{-- SUPPRIMER L'AFFECTATION DE CLASSE --}}

            <div style="border-top:1px solid #e5e7eb;margin-top:18px;padding-top:14px;">

                <form method="POST"
                      action="{{ route('school.class-subjects.destroy', [$school->slug, $classSubject->id]) }}"
                      onsubmit="return confirm('Retirer cette matière de la classe ? Les affectations des enseignants seront également supprimées.')">

                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-light" style="color:#dc2626;">
                        Retirer cette matière de la classe
                    </button>

                </form>

            </div>

        </div>

    @empty

        <div class="empty">
            <h3>Aucune classe associée</h3>
            <p>Cette matière n'est actuellement enseignée dans aucune classe.</p>
        </div>

    @endforelse

    {{-- AJOUTER LA MATIERE A UNE CLASSE --}}

    <div style="border-top:1px solid #e5e7eb;padding-top:22px;margin-top:22px;">

        <h3 style="margin-top:0;">Affecter à une nouvelle classe</h3>

        @php
            $availableClasses = $classes->reject(
                fn($class) => $subject->classSubjects->contains('class_id', $class->id)
            );
        @endphp

        @if($availableClasses->isNotEmpty())

            <form method="POST"
                  action="{{ route('school.subjects.classes.store', [$school->slug, $subject->id]) }}">

                @csrf

                <div class="form-grid">

                    <div class="field">
                        <label>Classe *</label>
                        <select name="class_id" required>
                            <option value="">Choisir une classe</option>

                            @foreach($availableClasses as $class)
                                <option value="{{ $class->id }}">
                                    {{ $class->name }}
                                    @if($class->level)
                                        — {{ $class->level }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label>Coefficient *</label>
                        <input
                            type="number"
                            name="coefficient"
                            value="1"
                            min="0.01"
                            max="999.99"
                            step="0.01"
                            required
                        >
                    </div>

                    <div class="field">
                        <label>Heures par semaine *</label>
                        <input
                            type="number"
                            name="weekly_hours"
                            value="2"
                            min="1"
                            max="60"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions" style="margin-top:18px;">
                    <button type="submit" class="btn btn-primary">
                        + Affecter la matière
                    </button>
                </div>

            </form>

        @else

            <p class="muted">
                Toutes les classes actives sont déjà associées à cette matière, ou aucune classe active n'est disponible.
            </p>

        @endif

    </div>

</div>

@endsection
