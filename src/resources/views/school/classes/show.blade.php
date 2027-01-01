
@extends('school.layout')

@section('title', $schoolClass->name)
@section('breadcrumb', 'Détail de la classe')

@section('content')

<style>
    .class-detail { max-width: 1200px; margin: auto; }

    .class-hero {
        background: white;
        border: 1px solid #e8eaf0;
        border-radius: 16px;
        padding: 25px;
        margin-bottom: 22px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
    }

    .class-hero h1 { margin: 0 0 8px; font-size: 25px; }
    .class-hero p { color: #8992a2; margin: 0; font-size: 13px; }

    .class-actions { display: flex; gap: 10px; flex-wrap: wrap; }

    .class-detail-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        margin-bottom: 22px;
    }

    .detail-stat {
        background: white;
        border: 1px solid #e8eaf0;
        border-radius: 13px;
        padding: 20px;
    }

    .detail-stat span { color: #8992a2; font-size: 13px; }
    .detail-stat strong { display: block; font-size: 27px; margin-top: 8px; }

    .detail-panel {
        background: white;
        border: 1px solid #e8eaf0;
        border-radius: 15px;
        padding: 23px;
        margin-bottom: 22px;
    }

    .detail-panel h2 { font-size: 17px; margin: 0 0 18px; }

    .detail-info-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .detail-info span {
        display: block;
        color: #8992a2;
        font-size: 12px;
        margin-bottom: 6px;
    }

    .detail-info strong { font-size: 14px; }

    .import-box {
        border: 2px dashed #d9dfeb;
        border-radius: 13px;
        padding: 28px;
        text-align: center;
        background: #fafbfe;
    }

    .import-box .import-icon { font-size: 36px; margin-bottom: 12px; }
    .import-box h3 { margin: 0 0 8px; font-size: 16px; }
    .import-box p { color: #8992a2; font-size: 13px; line-height: 1.6; }

    .detail-table { width: 100%; border-collapse: collapse; }
    .detail-table th, .detail-table td {
        text-align: left;
        padding: 13px 10px;
        border-bottom: 1px solid #edf0f5;
        font-size: 13px;
    }

    .detail-table th { color: #8992a2; font-weight: 600; }

    @media(max-width: 700px) {
        .class-detail-grid { grid-template-columns: 1fr; }
        .detail-info-grid { grid-template-columns: 1fr; }
        .class-hero { align-items: flex-start; }
        .detail-panel { padding: 17px; }
    }
</style>

<div class="class-detail">

    <div class="page-heading">
        <div>
            <h1>Gestion de la classe</h1>
            <p class="subtitle">Consultez les informations et gérez les élèves.</p>
        </div>

        <a href="{{ route('school.classes.index', $school->slug) }}"
           class="btn btn-light">
            ← Retour aux classes
        </a>
    </div>

    @if(session('success'))
        <div style="padding:14px 18px;background:#eaf8ef;color:#18743b;border-radius:10px;margin-bottom:20px;">
            {{ session('success') }}
        </div>
    @endif

    <div class="class-hero">
        <div>
            <h1>{{ $schoolClass->name }}</h1>
            <p>
                {{ $schoolClass->level ?: 'Niveau non précisé' }}
                · Année scolaire {{ $schoolClass->academic_year }}
            </p>
        </div>

        <div class="class-actions">
            <a href="{{ route('school.classes.edit', [$school->slug, $schoolClass->id]) }}"
               class="btn btn-light">
                Modifier la classe
            </a>

            <a href="{{ route('school.classes.students', [$school->slug, $schoolClass->id]) }}"
               class="btn btn-primary">
                Voir les élèves →
            </a>
        </div>
    </div>

    <div class="class-detail-grid">
        <div class="detail-stat">
            <span>Effectif actuel</span>
            <strong>{{ $schoolClass->students_count }}</strong>
        </div>

        <div class="detail-stat">
            <span>Garçons</span>
            <strong>{{ $boys }}</strong>
        </div>

        <div class="detail-stat">
            <span>Filles</span>
            <strong>{{ $girls }}</strong>
        </div>
    </div>

    <div class="detail-panel">
        <h2>Informations de la classe</h2>

        <div class="detail-info-grid">
            <div class="detail-info">
                <span>Nom de la classe</span>
                <strong>{{ $schoolClass->name }}</strong>
            </div>

            <div class="detail-info">
                <span>Niveau</span>
                <strong>{{ $schoolClass->level ?: 'Non défini' }}</strong>
            </div>

            <div class="detail-info">
                <span>Année scolaire</span>
                <strong>{{ $schoolClass->academic_year }}</strong>
            </div>

            <div class="detail-info">
                <span>Capacité maximale</span>
                <strong>{{ $schoolClass->capacity ?: 'Non définie' }}</strong>
            </div>

            <div class="detail-info">
                <span>Statut</span>
                <strong>{{ $schoolClass->status === 'active' ? 'Active' : 'Inactive' }}</strong>
            </div>
        </div>
    </div>

    <div class="detail-panel">
        <h2>Importation des élèves par Excel</h2>

        <div class="import-box">
            <div class="import-icon">📊</div>

            <h3>Importer toute une liste d'élèves</h3>

            <p>
                Vous pourrez télécharger notre modèle Excel, compléter
                les informations des élèves et importer toute la liste
                en une seule opération.
            </p>

            <p>
                L'importation comprendra une vérification des matricules,
                des doublons et des erreurs avant tout enregistrement.
            </p>

            <span class="btn btn-light" style="opacity:.7;cursor:default;">
                Importation Excel — Prochaine étape
            </span>
        </div>
    </div>

    <div class="detail-panel">
        <h2>Derniers élèves inscrits</h2>

        @if($students->isEmpty())
            <div style="text-align:center;padding:30px 10px;color:#8992a2;">
                <div style="font-size:35px;margin-bottom:10px;">👨‍🎓</div>
                <strong>Aucun élève dans cette classe</strong>
                <p style="font-size:13px;">
                    Les élèves apparaîtront ici après leur inscription.
                </p>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table class="detail-table">
                    <thead>
                        <tr>
                            <th>Matricule</th>
                            <th>Prénom</th>
                            <th>Nom</th>
                            <th>Sexe</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($students as $student)
                            <tr>
                                <td>{{ $student->student_number }}</td>
                                <td>{{ $student->first_name }}</td>
                                <td><strong>{{ $student->last_name }}</strong></td>
                                <td>{{ $student->gender ?: '—' }}</td>
                                <td>{{ $student->status === 'active' ? 'Actif' : 'Inactif' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:18px;">
                <a href="{{ route('school.classes.students', [$school->slug, $schoolClass->id]) }}"
                   class="btn btn-light">
                    Consulter tous les élèves →
                </a>
            </div>
        @endif
    </div>

</div>

@endsection
