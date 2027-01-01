
@extends('school.layout')

@section('title', 'Gestion des élèves')
@section('breadcrumb', 'Élèves')

@section('content')

<div class="page-heading">
    <div>
        <h1>Gestion des élèves</h1>
        <p class="subtitle">Gérez les inscriptions et les dossiers de vos élèves.</p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('school.students.import', $school->slug) }}" class="btn btn-light">
            Importer Excel
        </a>

        <a href="{{ route('school.students.create', $school->slug) }}" class="btn btn-primary">
            + Inscrire un élève
        </a>
    </div>
</div>

@if(session('success'))
    <div class="panel" style="border-left:4px solid #16a34a;color:#15803d;margin-bottom:18px;padding:15px">
        {{ session('success') }}
    </div>
@endif

<div class="stats">
    <div class="stat">
        <div class="stat-top">
            <span>Total des élèves</span>
            <span class="stat-icon">♙</span>
        </div>
        <div class="stat-number">{{ number_format($totalStudents, 0, ',', ' ') }}</div>
        <div class="stat-note">Dossiers enregistrés</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Élèves actifs</span>
            <span class="stat-icon">✓</span>
        </div>
        <div class="stat-number">{{ number_format($activeStudents, 0, ',', ' ') }}</div>
        <div class="stat-note">Élèves actuellement inscrits</div>
    </div>

    <div class="stat">
        <div class="stat-top">
            <span>Inscriptions cette année</span>
            <span class="stat-icon">✚</span>
        </div>
        <div class="stat-number">{{ number_format($newStudents, 0, ',', ' ') }}</div>
        <div class="stat-note">Depuis janvier {{ now()->year }}</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Liste des élèves</h2>

        <form method="GET" class="filters">
            <input
                type="search"
                name="search"
                placeholder="Nom ou matricule..."
                value="{{ request('search') }}"
            >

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
                <option value="active" @selected(request('status') === 'active')>
                    Actifs
                </option>
                <option value="inactive" @selected(request('status') === 'inactive')>
                    Inactifs
                </option>
            </select>

            <button class="btn btn-primary" type="submit">
                Filtrer
            </button>

            <a href="{{ route('school.students.index', $school->slug) }}" class="btn btn-light">
                Réinitialiser
            </a>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Élève</th>
                    <th>Matricule</th>
                    <th>Classe</th>
                    <th>Contact</th>
                    <th>Inscription</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse($students as $student)
                    <tr>
                        <td>
                            <div class="student-cell">
                                @if($student->photo)
                                    <img
                                        class="student-photo"
                                        src="{{ asset('storage/'.$student->photo) }}"
                                        alt=""
                                    >
                                @else
                                    <div class="student-initial">
                                        {{ mb_strtoupper(mb_substr($student->first_name, 0, 1).mb_substr($student->last_name, 0, 1)) }}
                                    </div>
                                @endif

                                <div>
                                    {{ $student->first_name }} {{ $student->last_name }}

                                    <div class="muted" style="font-size:10px">
                                        {{ $student->gender ?: 'Non renseigné' }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>{{ $student->student_number }}</td>

                        <td>{{ $student->schoolClass?->name ?? 'Non affecté' }}</td>

                        <td>{{ $student->phone ?: '—' }}</td>

                        <td>{{ $student->enrollment_date?->format('d/m/Y') }}</td>

                        <td>
                            <span
                                class="pill"
                                style="{{ $student->status !== 'active' ? 'background:#fff1e7;color:#b45309' : '' }}"
                            >
                                {{ $student->status === 'active' ? 'Actif' : 'Inactif' }}
                            </span>
                        </td>

                        <td>
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                <a
                                    href="{{ route('school.students.edit', [$school->slug, $student->id]) }}"
                                    class="btn btn-light"
                                >
                                    Modifier
                                </a>

                                <form
                                    action="{{ route('school.students.destroy', [$school->slug, $student->id]) }}"
                                    method="POST"
                                    onsubmit="return confirm('Voulez-vous vraiment supprimer le dossier de cet élève ?')"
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
                                <div style="font-size:35px;margin-bottom:10px">♙</div>

                                <strong>Aucun élève pour le moment</strong>

                                <p>Commencez par inscrire votre premier élève.</p>

                                <a
                                    href="{{ route('school.students.create', $school->slug) }}"
                                    class="btn btn-primary"
                                >
                                    + Inscrire un élève
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">
        {{ $students->links() }}
    </div>
</div>

@endsection
