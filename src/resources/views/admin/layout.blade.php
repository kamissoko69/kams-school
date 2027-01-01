<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Administration') | KAMSTECH SCHOOL</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: #172033; font-family: Arial, sans-serif; }
        .sidebar { position: fixed; inset: 0 auto 0 0; width: 245px; background: #0b1425; color: white; padding: 28px 18px; overflow-y: auto; }
        .brand { font-size: 19px; font-weight: 800; color: #60a5fa; letter-spacing: 1px; }
        .brand small { display: block; font-size: 10px; color: #94a3b8; margin-top: 7px; }
        .nav-title { color: #64748b; font-size: 11px; margin: 35px 12px 12px; text-transform: uppercase; }
        .nav-link { display: block; padding: 13px 14px; color: #cbd5e1; text-decoration: none; border-radius: 8px; margin-bottom: 5px; }
        .nav-link.active, .nav-link:hover { background: #1e3a5f; color: white; }
        .main { margin-left: 245px; min-height: 100vh; }
        .topbar { background: white; padding: 22px 32px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; }
        .content { padding: 32px; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
        .stat, .panel { background: white; padding: 22px; border-radius: 13px; border: 1px solid #e2e8f0; }
        .stat span { color: #64748b; font-size: 13px; }
        .stat strong { display: block; font-size: 30px; margin-top: 13px; }
        .panel { margin-top: 25px; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { padding: 14px 10px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { color: #64748b; font-size: 12px; }
        .status { padding: 6px 10px; border-radius: 20px; font-size: 12px; background: #e2e8f0; display: inline-block; }
        .active-status { background: #dcfce7; color: #166534; }
        .pending-status { background: #fef3c7; color: #92400e; }
        .suspended-status { background: #fee2e2; color: #991b1b; }
        .logout { background: none; border: 0; color: #64748b; cursor: pointer; font-size: 14px; }
        .btn { display: inline-block; padding: 11px 16px; background: #2563eb; color: white; text-decoration: none; border: 0; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn:hover { background: #1d4ed8; }
        .btn-secondary { background: #e2e8f0; color: #172033; }
        .btn-danger { background: #dc2626; }
        .alert { padding: 14px 18px; border-radius: 8px; margin-bottom: 20px; background: #dcfce7; color: #166534; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .field { display: flex; flex-direction: column; gap: 7px; }
        .field.full { grid-column: 1 / -1; }
        .field label { font-size: 13px; font-weight: 700; color: #475569; }
        .field input, .field select, .field textarea { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; background: white; }
        .field textarea { min-height: 85px; resize: vertical; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 22px; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 15px; flex-wrap: wrap; }
        .toolbar form { display: flex; gap: 8px; flex-wrap: wrap; }
        .toolbar input, .toolbar select { padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; }
        .table-wrap { overflow-x: auto; }
        .muted { color: #64748b; }
        @media(max-width: 900px) {
            .sidebar { width: 190px; }
            .main { margin-left: 190px; }
            .stats { grid-template-columns: repeat(2, 1fr); }
        }
        @media(max-width: 600px) {
            .sidebar { position: static; width: 100%; }
            .main { margin-left: 0; }
            .content { padding: 16px; }
            .topbar { padding: 18px; }
            .form-grid { grid-template-columns: 1fr; }
            .field.full { grid-column: auto; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">KAMSTECH <span style="color:white">SCHOOL</span>
            <small>POWERED BY KAMSTECH GROUP</small>
        </div>

        <div class="nav-title">Plateforme</div>
        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">▦ Tableau de bord</a>
        <a class="nav-link {{ request()->routeIs('admin.schools.*') ? 'active' : '' }}" href="{{ route('admin.schools.index') }}">▣ Établissements</a>

        <div class="nav-title">Administration</div>
        <a class="nav-link" href="#">Utilisateurs</a>
        <a class="nav-link" href="#">Abonnements</a>
        <a class="nav-link" href="#">Paramètres</a>
    </aside>

    <main class="main">
        <header class="topbar">
            <strong>@yield('heading', 'Administration')</strong>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="logout" type="submit">Déconnexion ↗</button>
            </form>
        </header>

        <section class="content">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert" style="background:#fee2e2;color:#991b1b">
                    <strong>Certains champs sont incorrects :</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </section>
    </main>
</body>
</html>