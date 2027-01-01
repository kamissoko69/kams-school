
@extends('school.layout')

@section('title', 'Enseignants & Personnel')
@section('breadcrumb', 'Enseignants & Personnel')

@section('content')

<div class="page-heading">
    <div>
        <h1>Enseignants & Personnel</h1>
        <p class="subtitle">Gérez les enseignants et les membres du personnel de votre établissement.</p>
    </div>

    <a href="{{ route('school.employees.create', $school->slug) }}" class="btn btn-primary">
        + Ajouter un membre
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if(session('error'))
    <div class="alert alert-error">{{ session('error') }}</div>
@endif

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>Total du personnel</span>
            <span class="stat-icon">👥</span>
        </div>
        <div class="stat-number">{{ $totalEmployees }}</div>
        <div class="stat-note">Membres enregistrés</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Personnel actif</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number">{{ $activeEmployees }}</div>
        <div class="stat-note">Membres en activité</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Enseignants</span>
            <span class="stat-icon">🎓</span>
        </div>
        <div class="stat-number">{{ $teachers }}</div>
        <div class="stat-note">Enseignants enregistrés</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Liste du personnel</h2>
            <p class="muted">Consultez et gérez les membres de votre établissement.</p>
        </div>
    </div>

    <form method="GET" action="{{ route('school.employees.index', $school->slug) }}" class="filters">
        <input
            type="text"
            name="search"
            placeholder="Rechercher un nom ou un matricule..."
            value="{{ request('search') }}"
        >

        <select name="type">
            <option value="">Tous les types</option>
            <option value="teacher" @selected(request('type') === 'teacher')>Enseignant</option>
            <option value="administrative" @selected(request('type') === 'administrative')>Administratif</option>
            <option value="supervisor" @selected(request('type') === 'supervisor')>Surveillant</option>
            <option value="other" @selected(request('type') === 'other')>Autre</option>
        </select>

        <select name="status">
            <option value="">Tous les statuts</option>
            <option value="active" @selected(request('status') === 'active')>Actif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Inactif</option>
        </select>

        <button type="submit" class="btn btn-primary">Filtrer</button>

        <a href="{{ route('school.employees.index', $school->slug) }}" class="btn btn-light">
            Réinitialiser
        </a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Personnel</th>
                    <th>Matricule</th>
                    <th>Fonction</th>
                    <th>Type</th>
                    <th>Téléphone</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse($employees as $employee)
                    <tr>
                        <td>
                            <div class="student-cell">
                                @if($employee->photo)
                                    <img
                                        src="{{ asset('storage/' . $employee->photo) }}"
                                        alt="Photo"
                                        class="student-photo"
                                    >
                                @else
                                    <div class="student-initial">
                                        {{ strtoupper(substr($employee->first_name, 0, 1) . substr($employee->last_name, 0, 1)) }}
                                    </div>
                                @endif

                                <div>
                                    <strong>{{ $employee->first_name }} {{ $employee->last_name }}</strong>
                                    <div class="muted">{{ $employee->email ?: 'Aucun e-mail' }}</div>
                                </div>
                            </div>
                        </td>

                        <td>{{ $employee->employee_number }}</td>

                        <td>{{ $employee->position }}</td>

                        <td>
                            @switch($employee->employee_type)
                                @case('teacher')
                                    Enseignant
                                    @break
                                @case('administrative')
                                    Administratif
                                    @break
                                @case('supervisor')
                                    Surveillant
                                    @break
                                @default
                                    Autre
                            @endswitch
                        </td>

                        <td>{{ $employee->phone ?: '—' }}</td>

                        <td>
                            @if($employee->status === 'active')
                                <span class="pill">Actif</span>
                            @else
                                <span class="pill">Inactif</span>
                            @endif
                        </td>

                        <td>
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                <a
                                    href="{{ route('school.employees.edit', [$school->slug, $employee->id]) }}"
                                    class="btn btn-light"
                                >
                                    Modifier
                                </a>

                                <form
                                    action="{{ route('school.employees.destroy', [$school->slug, $employee->id]) }}"
                                    method="POST"
                                    onsubmit="return confirm('Voulez-vous vraiment supprimer ce membre du personnel ?')"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-light"
                                        style="color:#dc2626;border:1px solid #fecaca">
                                        Supprimer
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty">
                                <h3>Aucun membre du personnel</h3>
                                <p>Commencez par ajouter un enseignant ou un membre du personnel.</p>
                                <a href="{{ route('school.employees.create', $school->slug) }}" class="btn btn-primary">
                                    Ajouter un membre
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $employees->links() }}
    </div>
</div>

@endsection
