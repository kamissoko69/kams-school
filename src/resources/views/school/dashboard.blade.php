
@extends('school.layout')

@section('title', 'Vue d’ensemble')
@section('breadcrumb', 'Vue d’ensemble')

@section('content')

<style>
    .overview { display: flex; flex-direction: column; gap: 24px; }
    .overview-welcome {
        padding: 28px;
        border-radius: 18px;
        color: white;
        background: linear-gradient(115deg, var(--primary), #172033);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
    }
    .overview-welcome h1 { margin: 0 0 8px; font-size: 25px; }
    .overview-welcome p { margin: 0; opacity: .85; }
    .overview-welcome .welcome-mark {
        width: 65px; height: 65px; border-radius: 18px;
        background: rgba(255,255,255,.15);
        display: grid; place-items: center;
        font-size: 30px;
    }
    .overview-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 17px;
    }
    .overview-stat {
        background: white; border: 1px solid #e8ebf0;
        border-radius: 15px; padding: 22px;
        display: flex; align-items: center; gap: 16px;
        min-width: 0;
    }
    .overview-stat-icon {
        width: 49px; height: 49px; flex-shrink: 0;
        display: grid; place-items: center;
        border-radius: 13px; font-size: 22px;
        background: #f1f3f8;
    }
    .overview-stat small { color: #778196; display: block; margin-bottom: 7px; }
    .overview-stat strong { font-size: 27px; color: #172033; }
    .overview-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(280px, 1fr);
        gap: 20px;
    }
    .overview-panel {
        background: white; border: 1px solid #e8ebf0;
        border-radius: 15px; padding: 22px; min-width: 0;
    }
    .overview-panel-header {
        display: flex; justify-content: space-between;
        align-items: center; gap: 12px; margin-bottom: 20px;
    }
    .overview-panel-header h2 { margin: 0; font-size: 16px; color: #172033; }
    .overview-panel-header a {
        color: var(--primary); text-decoration: none;
        font-size: 13px; font-weight: 600;
    }
    .overview-table { width: 100%; border-collapse: collapse; }
    .overview-table th {
        text-align: left; color: #8992a3; font-size: 11px;
        text-transform: uppercase; letter-spacing: .5px;
        padding: 11px 8px; border-bottom: 1px solid #edf0f4;
    }
    .overview-table td {
        padding: 13px 8px; border-bottom: 1px solid #f0f2f5;
        font-size: 13px; color: #344054;
    }
    .overview-table tr:last-child td { border-bottom: 0; }
    .overview-name { font-weight: 600; color: #172033; }
    .overview-muted { color: #8a94a6; }
    .overview-count {
        display: inline-flex; align-items: center;
        justify-content: center; min-width: 32px;
        padding: 5px 9px; border-radius: 20px;
        background: #f1f3f8; font-weight: 700;
    }
    .overview-empty {
        padding: 25px 10px; text-align: center;
        color: #8a94a6; font-size: 13px;
    }
    @media(max-width: 900px) {
        .overview-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .overview-grid { grid-template-columns: 1fr; }
    }
    @media(max-width: 560px) {
        .overview-stats { grid-template-columns: 1fr; }
        .overview-welcome { padding: 22px; }
        .overview-welcome h1 { font-size: 21px; }
        .overview-panel { padding: 16px; overflow-x: auto; }
    }
</style>

<div class="overview">

    <section class="overview-welcome">
        <div>
            <h1>Vue d’ensemble</h1>
            <p>Bienvenue dans l’espace de gestion de {{ $school->name }}.</p>
            <p style="margin-top:10px;font-size:13px;">
                Voici la situation actuelle de votre établissement.
            </p>
        </div>
        <div class="welcome-mark">⌂</div>
    </section>

    <section class="overview-stats">

        <div class="overview-stat">
            <div class="overview-stat-icon">🎓</div>
            <div>
                <small>Total des élèves</small>
                <strong>{{ number_format($studentCount, 0, ',', ' ') }}</strong>
            </div>
        </div>

        <div class="overview-stat">
            <div class="overview-stat-icon">🏫</div>
            <div>
                <small>Classes et niveaux</small>
                <strong>{{ number_format($classCount, 0, ',', ' ') }}</strong>
            </div>
        </div>

        <div class="overview-stat">
            <div class="overview-stat-icon">👥</div>
            <div>
                <small>Personnel et enseignants</small>
                <strong>{{ number_format($employeeCount, 0, ',', ' ') }}</strong>
            </div>
        </div>

    </section>

    <section class="overview-grid">

        <div class="overview-panel">
            <div class="overview-panel-header">
                <h2>Dernières inscriptions</h2>
                <a href="{{ route('school.students.index', $school->slug) }}">
                    Voir tous les élèves →
                </a>
            </div>

            @if($recentStudents->isNotEmpty())
                <table class="overview-table">
                    <thead>
                        <tr>
                            <th>Élève</th>
                            <th>Matricule</th>
                            <th>Classe</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentStudents as $student)
                            <tr>
                                <td>
                                    <span class="overview-name">
                                        {{ $student->first_name }} {{ $student->last_name }}
                                    </span>
                                </td>
                                <td>{{ $student->student_number }}</td>
                                <td>
                                    {{ $student->schoolClass?->name ?? 'Non affecté' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="overview-empty">
                    Aucun élève inscrit pour le moment.
                </div>
            @endif
        </div>

        <div class="overview-panel">
            <div class="overview-panel-header">
                <h2>Effectifs par classe</h2>
                <a href="{{ route('school.classes.index', $school->slug) }}">
                    Gérer les classes →
                </a>
            </div>

            @if($classesOverview->isNotEmpty())
                <table class="overview-table">
                    <thead>
                        <tr>
                            <th>Classe</th>
                            <th>Élèves</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($classesOverview as $class)
                            <tr>
                                <td>
                                    <span class="overview-name">{{ $class->name }}</span>
                                </td>
                                <td>
                                    <span class="overview-count">{{ $class->students_count }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="overview-empty">
                    Aucune classe créée pour le moment.
                </div>
            @endif
        </div>

    </section>

</div>

@endsection
