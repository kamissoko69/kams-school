
@extends('school.layout')

@section('title', 'Vérification de l’importation')
@section('breadcrumb', 'Aperçu de l’importation')

@section('content')
<div class="page-heading">
    <div>
        <h1>Vérification de l'importation</h1>
        <p class="subtitle">Classe sélectionnée : {{ $class->name }} — {{ $class->academic_year }}</p>
    </div>
    <a href="{{ route('school.students.import', $school->slug) }}" class="btn btn-light">
        Retour
    </a>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-top"><span>Total des lignes</span></div>
        <div class="stat-number">{{ count($rows) }}</div>
        <div class="stat-note">Lignes trouvées dans le fichier</div>
    </div>
    <div class="stat">
        <div class="stat-top"><span>Lignes valides</span></div>
        <div class="stat-number" style="color:#15803d">{{ $validCount }}</div>
        <div class="stat-note">Prêtes à être importées</div>
    </div>
    <div class="stat">
        <div class="stat-top"><span>Lignes avec erreurs</span></div>
        <div class="stat-number" style="color:#dc2626">{{ $errorCount }}</div>
        <div class="stat-note">À corriger avant importation</div>
    </div>
</div>

@if($errorCount > 0)
    <div class="panel" style="border-left:4px solid #dc2626;margin-bottom:20px">
        <strong style="color:#b91c1c">Importation bloquée</strong>
        <p class="muted">Certaines lignes contiennent des erreurs. Corrige ton fichier Excel et recommence l'importation. Aucun élève n'a encore été enregistré.</p>
    </div>
@else
    <div class="panel" style="border-left:4px solid #16a34a;margin-bottom:20px">
        <strong style="color:#15803d">Toutes les lignes sont valides</strong>
        <p class="muted">Tu peux confirmer l'importation. Les élèves seront inscrits dans la classe sélectionnée.</p>
    </div>
@endif

<div class="panel">
    <div class="panel-head">
        <h2>Aperçu des élèves</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Ligne</th>
                    <th>Matricule</th>
                    <th>Prénom et nom</th>
                    <th>Sexe</th>
                    <th>Date de naissance</th>
                    <th>Parent</th>
                    <th>Vérification</th>
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $row['line'] }}</td>
                        <td>{{ $row['student_number'] ?: 'Généré automatiquement' }}</td>
                        <td>{{ $row['first_name'] }} {{ $row['last_name'] }}</td>
                        <td>{{ $row['gender'] ?: '—' }}</td>
                        <td>{{ $row['date_of_birth'] ?: '—' }}</td>
                        <td>{{ $row['guardian_name'] ?: '—' }}</td>
                        <td>
                            @if(count($row['errors']))
                                <span class="pill" style="background:#fee2e2;color:#b91c1c">Erreur</span>
                                @foreach($row['errors'] as $error)
                                    <div style="font-size:12px;color:#b91c1c;margin-top:4px">
                                        {{ $error }}
                                    </div>
                                @endforeach
                            @else
                                <span class="pill" style="background:#dcfce7;color:#166534">Valide</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="padding:18px;display:flex;gap:10px;flex-wrap:wrap">
        @if($errorCount === 0)
            <form method="POST" action="{{ route('school.students.import.confirm', $school->slug) }}"
                  onsubmit="return confirm('Confirmer l’importation de {{ count($rows) }} élève(s) ?')">
                @csrf
                <button type="submit" class="btn btn-primary">
                    Confirmer l'importation ({{ count($rows) }})
                </button>
            </form>
        @else
            <a href="{{ route('school.students.import', $school->slug) }}" class="btn btn-primary">
                Recommencer avec un fichier corrigé
            </a>
        @endif
    </div>
</div>
@endsection
