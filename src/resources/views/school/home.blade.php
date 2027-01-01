
@extends('school.layout')

@section('title', 'Accueil')
@section('breadcrumb', 'Accueil')

@section('content')

<style>
    .home-page { display:flex; flex-direction:column; gap:25px; }

    .welcome-hero {
        position:relative;
        overflow:hidden;
        border-radius:20px;
        padding:34px;
        color:white;
        background:linear-gradient(115deg, #111827 0%, #26344d 65%, {{ $school->primary_color ?: '#d42b2b' }} 150%);
        min-height:220px;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:25px;
    }

    .welcome-hero:after {
        content:"";
        position:absolute;
        width:270px;
        height:270px;
        border:1px solid rgba(255,255,255,.10);
        border-radius:50%;
        right:50px;
        top:-110px;
        box-shadow:0 0 0 35px rgba(255,255,255,.025),0 0 0 70px rgba(255,255,255,.025);
    }

    .welcome-content { position:relative; z-index:1; max-width:620px; }
    .welcome-eyebrow {
        font-size:10px;
        font-weight:800;
        letter-spacing:2px;
        color:#cbd5e1;
        margin-bottom:14px;
    }
    .welcome-title {
        font-size:30px;
        line-height:1.2;
        font-weight:800;
        margin:0 0 12px;
        letter-spacing:-1px;
    }
    .welcome-description {
        color:#d1d9e6;
        font-size:13px;
        line-height:1.8;
        max-width:510px;
        margin:0;
    }
    .welcome-actions { display:flex; gap:10px; flex-wrap:wrap; margin-top:23px; }
    .welcome-btn {
        display:inline-flex;
        align-items:center;
        justify-content:center;
        gap:8px;
        padding:12px 17px;
        border-radius:9px;
        font-size:12px;
        font-weight:800;
        transition:.2s;
    }
    .welcome-btn:hover { transform:translateY(-2px); }
    .welcome-btn-primary { background:white; color:#172033; }
    .welcome-btn-secondary {
        color:white;
        border:1px solid rgba(255,255,255,.3);
        background:rgba(255,255,255,.08);
    }
    .welcome-school-mark {
        position:relative;
        z-index:1;
        width:105px;
        height:105px;
        flex-shrink:0;
        border-radius:25px;
        background:rgba(255,255,255,.12);
        border:1px solid rgba(255,255,255,.2);
        display:grid;
        place-items:center;
        font-size:42px;
        font-weight:800;
        backdrop-filter:blur(8px);
    }

    .home-section-heading {
        display:flex;
        align-items:flex-end;
        justify-content:space-between;
        gap:12px;
        margin-bottom:15px;
    }
    .home-section-heading h2 { font-size:17px; margin:0 0 5px; }
    .home-section-heading p { margin:0; font-size:12px; color:var(--muted); }

    .module-grid {
        display:grid;
        grid-template-columns:repeat(3,minmax(0,1fr));
        gap:16px;
    }
    .module-card {
        position:relative;
        display:flex;
        flex-direction:column;
        min-height:175px;
        padding:21px;
        border:1px solid #e9edf3;
        border-radius:15px;
        background:white;
        transition:all .22s ease;
        color:#182230;
    }
    a.module-card:hover {
        transform:translateY(-4px);
        border-color:{{ $school->primary_color ?: '#d42b2b' }};
        box-shadow:0 12px 28px rgba(15,23,42,.08);
    }
    .module-card-top {
        display:flex;
        align-items:center;
        justify-content:space-between;
        margin-bottom:17px;
    }
    .module-icon {
        width:46px;
        height:46px;
        display:grid;
        place-items:center;
        border-radius:13px;
        font-size:21px;
        background:#f1f4f9;
    }
    .module-arrow {
        color:#98a2b3;
        font-size:19px;
        transition:.2s;
    }
    a.module-card:hover .module-arrow {
        color:{{ $school->primary_color ?: '#d42b2b' }};
        transform:translateX(4px);
    }
    .module-card h3 { font-size:14px; margin:0 0 7px; }
    .module-card p {
        color:var(--muted);
        font-size:11px;
        line-height:1.6;
        margin:0;
    }
    .module-card-bottom {
        display:flex;
        align-items:center;
        justify-content:space-between;
        margin-top:auto;
        padding-top:17px;
        font-size:10px;
        color:#8b95a5;
        font-weight:700;
    }
    .module-status {
        display:inline-flex;
        align-items:center;
        gap:5px;
        color:#16834a;
    }
    .module-status:before {
        content:"";
        width:6px;
        height:6px;
        border-radius:50%;
        background:#22c55e;
    }
    .module-card.disabled {
        background:#fafbfc;
        border-style:dashed;
        opacity:.72;
        cursor:not-allowed;
    }
    .module-card.disabled .module-icon { background:#edf0f4; }
    .coming-label {
        font-size:9px;
        color:#8b95a5;
        background:#eef1f5;
        border-radius:20px;
        padding:5px 8px;
        font-weight:800;
    }

    .home-footer {
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:12px;
        border-top:1px solid #e9edf3;
        padding-top:17px;
        color:#98a2b3;
        font-size:10px;
    }

    @media(max-width:1000px) {
        .module-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
    }
    @media(max-width:650px) {
        .welcome-hero { padding:25px 21px; min-height:auto; }
        .welcome-title { font-size:24px; }
        .welcome-school-mark { display:none; }
        .module-grid { grid-template-columns:1fr; }
        .home-footer { align-items:flex-start; flex-direction:column; }
    }
</style>

<div class="home-page">

    <section class="welcome-hero">
        <div class="welcome-content">
            <div class="welcome-eyebrow">PLATEFORME DE GESTION SCOLAIRE</div>

            <h1 class="welcome-title">
                Bienvenue, {{ auth()->user()->name }} 👋
            </h1>

            <p class="welcome-description">
                Retrouvez tous les outils nécessaires pour piloter
                {{ $school->name }}. Gérez vos élèves, vos classes et votre
                personnel depuis un seul espace.
            </p>

            <div class="welcome-actions">
                <a href="{{ route('school.dashboard', $school->slug) }}"
                   class="welcome-btn welcome-btn-primary">
                    <span>▦</span> Vue d'ensemble
                </a>

                <a href="{{ route('school.students.index', $school->slug) }}"
                   class="welcome-btn welcome-btn-secondary">
                    <span>＋</span> Gérer les élèves
                </a>
            </div>
        </div>

        <div class="welcome-school-mark">
            @if($school->logo)
                <img src="{{ $school->logo }}" alt="Logo de {{ $school->name }}"
                     style="width:100%;height:100%;object-fit:cover;border-radius:24px;">
            @else
                {{ mb_strtoupper(mb_substr($school->name, 0, 1)) }}
            @endif
        </div>
    </section>

    <section>
        <div class="home-section-heading">
            <div>
                <h2>Votre espace de travail</h2>
                <p>Accédez directement aux différents services de votre établissement.</p>
            </div>
        </div>

        <div class="module-grid">

            <a href="{{ route('school.dashboard', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#edf2ff;color:#435bd5;">▦</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Vue d'ensemble</h3>
                <p>Consultez les indicateurs et la situation générale de votre établissement.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Consulter</span>
                </div>
            </a>

            <a href="{{ route('school.students.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#eaf8f1;color:#16834a;">♙</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Gestion des élèves</h3>
                <p>Inscriptions, dossiers individuels, affectations et suivi des élèves.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.classes.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#fff4e8;color:#c47722;">▤</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Classes et niveaux</h3>
                <p>Organisez les classes, les niveaux et les effectifs de l'établissement.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.subjects.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#fff0f0;color:#d42b2b;">&#9776;</div>
                    <span class="module-arrow">&#8599;</span>
                </div>
                <h3>Gestion des matières</h3>
                <p>Organisez les matières, leurs classes, les coefficients et les enseignants affectés.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.employees.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#f3edff;color:#8053c7;">♧</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Enseignants et personnel</h3>
                <p>Gérez les enseignants, les employés et les informations professionnelles.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.academic-years.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#e8f6ff;color:#0284c7;">🗓</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Années scolaires & périodes</h3>
                <p>Configurez l'année scolaire en cours et vos trimestres ou semestres.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.timetable.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#ecfdf3;color:#15803d;">◫</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Emploi du temps</h3>
                <p>Planifiez les créneaux par classe et par enseignant avec détection de conflits.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.attendance.students.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#fff4ed;color:#c2410c;">◷</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Présences et absences</h3>
                <p>Appel des élèves par classe ou créneau, et suivi des présences du personnel.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.assessments.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#eef2ff;color:#4338ca;">✎</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Notes et examens</h3>
                <p>Créez vos devoirs et compositions, puis saisissez les notes sur 20.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.report-cards.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#fdf2f8;color:#be185d;">▤</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Bulletins scolaires</h3>
                <p>Calcul automatique des moyennes, rangs, mentions et édition imprimable.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.finances.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#ecfdf5;color:#047857;">◇</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Finances et paiements</h3>
                <p>Tarifs, contrats, échéanciers, factures, paiements et reçus imprimables.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Ouvrir le module</span>
                </div>
            </a>

            <a href="{{ route('school.settings.index', $school->slug) }}" class="module-card">
                <div class="module-card-top">
                    <div class="module-icon" style="background:#f1f5f9;color:#334155;">⚙</div>
                    <span class="module-arrow">↗</span>
                </div>
                <h3>Paramètres de l'école</h3>
                <p>Personnalisation de l'établissement, couleurs, bulletins et options régionales.</p>
                <div class="module-card-bottom">
                    <span class="module-status">Disponible</span>
                    <span>Configurer</span>
                </div>
            </a>

        </div>
    </section>

    <footer class="home-footer">
        <span>{{ $school->name }} · Espace de gestion</span>
        <span>Propulsé par KAMSTECH GROUP</span>
    </footer>

</div>

@endsection
