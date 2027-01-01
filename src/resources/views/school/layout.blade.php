
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Espace école') — KAMSTECH SCHOOL</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary: {{ $school->primary_color ?: '#d42b2b' }};
            --dark: #111827;
            --muted: #8993a5;
            --line: #edf0f4;
            --bg: #f6f7fb;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            font-family: 'DM Sans', Arial, sans-serif;
            background: var(--bg);
            color: #182230;
        }

        a { text-decoration: none; color: inherit; }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 255px;
            background: #111827;
            color: #fff;
            padding: 25px 17px;
            display: flex;
            flex-direction: column;
            z-index: 10;
            overflow-y: auto;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 8px 27px;
            border-bottom: 1px solid #293244;
        }

        .brand-logo {
            width: 43px;
            height: 43px;
            border-radius: 13px;
            object-fit: cover;
            background: #fff;
        }

        .brand-mark {
            width: 43px;
            height: 43px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            background: var(--primary);
            font-weight: 800;
            font-size: 19px;
        }

        .brand strong { display: block; font-size: 14px; }
        .brand small { color: #9ba6b7; font-size: 11px; }

        .nav-label {
            color: #788397;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.4px;
            margin: 27px 10px 11px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 12px 13px;
            margin: 3px 0;
            border-radius: 9px;
            color: #bdc6d4;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .nav-link:hover,
        .nav-link.active {
            background: var(--primary);
            color: #fff;
        }

        .nav-link span:first-child {
            width: 20px;
            text-align: center;
            font-size: 17px;
            flex-shrink: 0;
        }

        .nav-link.disabled {
            opacity: .38;
            cursor: not-allowed;
            pointer-events: none;
        }

        .nav-link .coming-soon {
            margin-left: auto;
            width: auto;
            font-size: 9px;
            color: #aab4c4;
            font-weight: 500;
        }

        .sidebar-bottom {
            margin-top: auto;
            border-top: 1px solid #293244;
            padding-top: 18px;
        }

        .main {
            margin-left: 255px;
            min-height: 100vh;
        }

        .topbar {
            height: 76px;
            background: white;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 35px;
        }

        .crumb { font-size: 13px; color: var(--muted); }

        .user-chip {
            display: flex;
            align-items: center;
            gap: 11px;
            font-size: 13px;
            font-weight: 700;
        }

        .avatar {
            width: 37px;
            height: 37px;
            border-radius: 50%;
            background: #f0e7e7;
            color: var(--primary);
            display: grid;
            place-items: center;
            font-weight: 800;
        }

        .content {
            padding: 32px 35px 50px;
            max-width: 1500px;
            margin: auto;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        h1 { font-size: 25px; margin: 0 0 6px; letter-spacing: -.7px; }
        .subtitle { color: var(--muted); font-size: 13px; margin: 0; }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 0;
            border-radius: 9px;
            padding: 11px 17px;
            font: 700 13px 'DM Sans', sans-serif;
            cursor: pointer;
            transition: .2s;
        }

        .btn-primary {
            color: white;
            background: var(--primary);
            box-shadow: 0 5px 13px color-mix(in srgb, var(--primary) 22%, transparent);
        }

        .btn-primary:hover { filter: brightness(.92); transform: translateY(-1px); }
        .btn-light { background: #f1f3f7; color: #384256; }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 23px;
        }

        .stat, .panel {
            background: white;
            border: 1px solid var(--line);
            border-radius: 14px;
        }

        .stat { padding: 20px; }

        .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: var(--muted);
            font-size: 12px;
            font-weight: 600;
        }

        .stat-icon {
            width: 39px;
            height: 39px;
            border-radius: 11px;
            display: grid;
            place-items: center;
            background: #fff0f0;
            color: var(--primary);
            font-size: 19px;
        }

        .stat-number { font-size: 28px; font-weight: 800; margin-top: 13px; letter-spacing: -1px; }
        .stat-note { color: var(--muted); font-size: 11px; margin-top: 3px; }
        .panel { overflow: hidden; }

        .panel-head {
            padding: 19px 21px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 1px solid var(--line);
            flex-wrap: wrap;
        }

        .panel-head h2 { font-size: 15px; margin: 0; }
        .filters { display: flex; gap: 9px; flex-wrap: wrap; }

        input, select, textarea {
            font: 13px 'DM Sans', sans-serif;
            border: 1px solid #e4e8ef;
            border-radius: 8px;
            padding: 11px 12px;
            background: white;
            color: #263247;
            outline: none;
            width: 100%;
        }

        input:focus, select:focus, textarea:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary) 12%, transparent);
        }

        .filters input { width: 220px; }
        .filters select { width: 155px; }
        .table-wrap { overflow-x: auto; }

        table { border-collapse: collapse; width: 100%; min-width: 680px; }

        th {
            background: #fafbfc;
            color: #8993a5;
            font-size: 10px;
            letter-spacing: .7px;
            text-transform: uppercase;
            text-align: left;
            padding: 14px 20px;
        }

        td { padding: 14px 20px; border-top: 1px solid #f0f2f6; font-size: 12px; }

        .student-cell { display: flex; align-items: center; gap: 11px; font-weight: 700; }

        .student-photo {
            width: 37px;
            height: 37px;
            object-fit: cover;
            border-radius: 11px;
            background: #f0f2f6;
        }

        .student-initial {
            width: 37px;
            height: 37px;
            border-radius: 11px;
            background: #fff0f0;
            color: var(--primary);
            display: grid;
            place-items: center;
            font-weight: 800;
        }

        .muted { color: var(--muted); }

        .pill {
            display: inline-block;
            border-radius: 30px;
            padding: 5px 9px;
            font-size: 10px;
            font-weight: 700;
            background: #e9f8ef;
            color: #16834a;
        }

        .empty { padding: 45px 20px; text-align: center; color: var(--muted); }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            padding: 23px;
        }

        .field label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 8px; }
        .field small { display: block; color: var(--muted); font-size: 11px; margin-top: 6px; }

        .section-title {
            grid-column: 1 / -1;
            border-bottom: 1px solid var(--line);
            padding-bottom: 11px;
            font-size: 13px;
            font-weight: 800;
            color: #344054;
            margin-top: 4px;
        }

        .form-actions {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 10px;
        }

        .alert { padding: 13px 16px; border-radius: 9px; margin-bottom: 18px; font-size: 13px; }
        .alert-success { background: #eaf8ef; color: #167443; }
        .alert-error { background: #fff0f0; color: #b42318; }
        .pagination { padding: 17px 20px; }
        .pagination nav { display: flex; justify-content: space-between; align-items: center; font-size: 12px; }

        @media(max-width:900px) {
            .sidebar { width: 76px; padding: 20px 10px; }
            .brand { justify-content: center; padding: 0 0 22px; }
            .brand strong, .brand small, .nav-label, .nav-link .nav-text, .coming-soon { display: none; }
            .nav-link { justify-content: center; padding: 13px 5px; }
            .nav-link span:first-child { font-size: 19px; }
            .main { margin-left: 76px; }
            .content { padding: 25px 18px; }
            .topbar { padding: 0 18px; }
        }

        @media(max-width:600px) {
            .stats { grid-template-columns: 1fr; }
            .form-grid { grid-template-columns: 1fr; padding: 17px; }
            .section-title, .form-actions { grid-column: 1; }
            .content { padding: 20px 12px; }
            .filters input, .filters select { width: 100%; }
            .filters { width: 100%; }
            .page-heading { align-items: flex-start; }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">
        @if($school->logo)
            <img class="brand-logo" src="{{ $school->logo }}" alt="Logo">
        @else
            <div class="brand-mark">{{ mb_strtoupper(mb_substr($school->name, 0, 1)) }}</div>
        @endif

        <div>
            <strong>{{ $school->name }}</strong>
            <small>Gestion scolaire</small>
        </div>
    </div>

    <div class="nav-label">MENU PRINCIPAL</div>

    @php
        $schoolRole = request()->attributes->get('school_role') ?? auth()->user()?->roleInSchool($school);
        $canViewStaffDashboard = in_array($schoolRole, \App\Support\SchoolRole::STAFF, true);
        $canManageSchool = in_array($schoolRole, \App\Support\SchoolRole::MANAGEMENT, true);
        $canTakeAttendance = in_array($schoolRole, \App\Support\SchoolRole::ATTENDANCE_TAKERS, true);
        $canManageGrades = in_array($schoolRole, \App\Support\SchoolRole::GRADE_MANAGERS, true);
        $canManageFinances = in_array($schoolRole, \App\Support\SchoolRole::FINANCE_MANAGERS, true);
    @endphp

    <a class="nav-link {{ request()->routeIs('school.home') ? 'active' : '' }}"
       href="{{ route('school.home', $school->slug) }}">
        <span>◈</span>
        <span class="nav-text">Accueil</span>
    </a>

    @if($canViewStaffDashboard)
        <a class="nav-link {{ request()->routeIs('school.dashboard') ? 'active' : '' }}"
           href="{{ route('school.dashboard', $school->slug) }}">
            <span>⌂</span>
            <span class="nav-text">Vue d'ensemble</span>
        </a>
    @endif

    @if($canManageSchool)
        <a class="nav-link {{ request()->routeIs('school.students.*') ? 'active' : '' }}"
           href="{{ route('school.students.index', $school->slug) }}">
            <span>♙</span>
            <span class="nav-text">Élèves</span>
        </a>

        <a class="nav-link {{ request()->routeIs('school.classes.*') ? 'active' : '' }}"
           href="{{ route('school.classes.index', $school->slug) }}">
            <span>▦</span>
            <span class="nav-text">Classes & niveaux</span>
        </a>

        <a class="nav-link {{ request()->routeIs('school.subjects.*') ? 'active' : '' }}"
           href="{{ route('school.subjects.index', $school->slug) }}">
            <span>&#9776;</span>
            <span class="nav-text">Matières</span>
        </a>

        <a class="nav-link {{ request()->routeIs('school.employees.*') ? 'active' : '' }}"
           href="{{ route('school.employees.index', $school->slug) }}">
            <span>♧</span>
            <span class="nav-text">Enseignants & Personnel</span>
        </a>

        <a class="nav-link {{ request()->routeIs('school.academic-years.*') ? 'active' : '' }}"
           href="{{ route('school.academic-years.index', $school->slug) }}">
            <span>🗓</span>
            <span class="nav-text">Années & périodes</span>
        </a>
    @endif

    <div class="nav-label">VIE SCOLAIRE</div>

    @if($canViewStaffDashboard)
        <a class="nav-link {{ request()->routeIs('school.timetable.*') ? 'active' : '' }}"
           href="{{ route('school.timetable.index', $school->slug) }}">
            <span>◫</span>
            <span class="nav-text">Emploi du temps</span>
        </a>
    @endif

    @if($canTakeAttendance)
        <a class="nav-link {{ request()->routeIs('school.attendance.*') ? 'active' : '' }}"
           href="{{ route('school.attendance.students.index', $school->slug) }}">
            <span>◷</span>
            <span class="nav-text">Présences</span>
        </a>
    @endif

    @if($canManageGrades)
        <a class="nav-link {{ request()->routeIs('school.assessments.*') ? 'active' : '' }}"
           href="{{ route('school.assessments.index', $school->slug) }}">
            <span>✎</span>
            <span class="nav-text">Notes & examens</span>
        </a>
    @endif

    @if($canViewStaffDashboard)
        <a class="nav-link {{ request()->routeIs('school.report-cards.*') ? 'active' : '' }}"
           href="{{ route('school.report-cards.index', $school->slug) }}">
            <span>▤</span>
            <span class="nav-text">Bulletins</span>
        </a>
    @endif

    <div class="nav-label">ADMINISTRATION</div>

    @if($canManageFinances)
        <a class="nav-link {{ request()->routeIs('school.finances.*') ? 'active' : '' }}"
           href="{{ route('school.finances.index', $school->slug) }}">
            <span>◇</span>
            <span class="nav-text">Finances & paiements</span>
        </a>
    @endif

    @if($canManageSchool)
        <a class="nav-link {{ request()->routeIs('school.settings.*') ? 'active' : '' }}"
           href="{{ route('school.settings.index', $school->slug) }}">
            <span>⚙</span>
            <span class="nav-text">Paramètres</span>
        </a>
    @endif

    <div class="sidebar-bottom">
        <form method="POST" action="{{ route('school.logout', $school->slug) }}">
            @csrf
            <button class="nav-link"
                    type="submit"
                    style="width:100%;background:transparent;border:0;cursor:pointer;text-align:left">
                <span>↪</span>
                <span class="nav-text">Déconnexion</span>
            </button>
        </form>

        <div style="padding:13px 8px 0;color:#788397;font-size:10px">
            Propulsé par KAMSTECH GROUP
        </div>
    </div>

</aside>

<div class="main">

    <header class="topbar">
        <div class="crumb">
            KAMSTECH SCHOOL / @yield('breadcrumb', 'Espace école')
        </div>

        <div class="user-chip">
            <div class="avatar">
                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
            </div>
            <span>{{ auth()->user()->name }}</span>
        </div>
    </header>

    <main class="content">

        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-error">
                <strong>Vérifie les informations saisies :</strong>
                <ul style="margin:7px 0 0;padding-left:18px">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

    </main>
</div>

</body>
</html>
