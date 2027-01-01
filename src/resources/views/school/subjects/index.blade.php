
@extends('school.layout')

@section('title', 'Gestion des matières')
@section('breadcrumb', 'Matières')

@section('content')

<div class="page-heading">
    <div>
        <h1>Gestion des matières</h1>
        <p class="subtitle">Organisez les matières enseignées dans votre établissement.</p>
    </div>

    <a href="{{ route('school.subjects.create', $school->slug) }}" class="btn btn-primary">
        + Ajouter une matière
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        {{ $errors->first() }}
    </div>
@endif

{{-- STATISTIQUES --}}

<div class="stats">
    <div class="stat">
        <div class="muted">Total des matières</div>
        <h2>{{ $totalSubjects }}</h2>
    </div>

    <div class="stat">
        <div class="muted">Matières actives</div>
        <h2>{{ $activeSubjects }}</h2>
    </div>

    <div class="stat">
        <div class="muted">Affectations aux classes</div>
        <h2>{{ $totalAssignments }}</h2>
    </div>
</div>

{{-- RECHERCHE ET FILTRES --}}

<div class="panel" style="margin-top:24px;">

    <form method="GET"
          action="{{ route('school.subjects.index', $school->slug) }}"
          class="filters">

        <input
            type="text"
            name="search"
            value="{{ request('search') }}"
            placeholder="Rechercher une matière ou un code..."
        >

        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>
                Active
            </option>
            <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>
                Inactive
            </option>
        </select>

        <button type="submit" class="btn btn-primary">
            Rechercher
        </button>

        @if(request()->hasAny(['search', 'status']))
            <a href="{{ route('school.subjects.index', $school->slug) }}"
               class="btn btn-light">
                Réinitialiser
            </a>
        @endif
    </form>

    {{-- TABLEAU DES MATIERES --}}

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Matière</th>
                    <th>Code</th>
                    <th>Classes</th>
                    <th>Enseignants</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse($subjects as $subject)

                    @php
                        $classCount = $subject->classSubjects->count();

                        $teacherCount = $subject->classSubjects
                            ->sum(fn($assignment) => $assignment->teacherAssignments->count());
                    @endphp

                    <tr>
                        <td>
                            <div style="font-weight:600;">
                                {{ $subject->name }}
                            </div>

                            @if($subject->description)
                                <div class="muted" style="font-size:12px; margin-top:4px;">
                                    {{ Str::limit($subject->description, 65) }}
                                </div>
                            @endif
                        </td>

                        <td>
                            {{ $subject->code ?: '—' }}
                        </td>

                        <td>
                            {{ $classCount }}
                        </td>

                        <td>
                            {{ $teacherCount }}
                        </td>

                        <td>
                            @if($subject->status === 'active')
                                <span class="pill" style="background:#dcfce7;color:#166534;">
                                    Active
                                </span>
                            @else
                                <span class="pill" style="background:#fee2e2;color:#991b1b;">
                                    Inactive
                                </span>
                            @endif
                        </td>

                        <td>
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">

                                <a href="{{ route('school.subjects.edit', [$school->slug, $subject->id]) }}"
                                   class="btn btn-light">
                                    Modifier
                                </a>

                                <form method="POST"
                                      action="{{ route('school.subjects.destroy', [$school->slug, $subject->id]) }}"
                                      onsubmit="return confirm('Supprimer cette matière et ses affectations aux classes ?')">

                                    @csrf
                                    @method('DELETE')

                                    <button type="submit"
                                            class="btn btn-light"
                                            style="color:#dc2626;">
                                        Supprimer
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>

                @empty

                    <tr>
                        <td colspan="6">
                            <div class="empty">
                                <h3>Aucune matière pour le moment</h3>
                                <p>Commencez par ajouter les matières enseignées dans votre établissement.</p>

                                <a href="{{ route('school.subjects.create', $school->slug) }}"
                                   class="btn btn-primary"
                                   style="margin-top:12px;">
                                    Ajouter une matière
                                </a>
                            </div>
                        </td>
                    </tr>

                @endforelse
            </tbody>
        </table>
    </div>

    {{-- PAGINATION --}}

    <div style="margin-top:20px;">
        {{ $subjects->links() }}
    </div>

</div>

@endsection
