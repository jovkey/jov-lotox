<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — jovlotoX Admin</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Alpine.js (interactivité légère) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- SortableJS (drag & drop carrousel) -->
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

    <style>
        /* ── Variables de marque jovlotoX ── */
        :root {
            --blue:       #1565C0;
            --blue-dark:  #003C8F;
            --blue-light: #5E92F3;
            --orange:     #FF6D00;
            --orange-lt:  #FF9E40;
            --white:      #FFFFFF;
            --surface:    #F5F7FA;
            --border:     #E8ECF0;
            --text:       #0D0D0D;
            --text-sec:   #616161;
            --success:    #2E7D32;
            --danger:     #C62828;
            --gold:       #FFD700;
            --sidebar-w:  260px;
        }

        * { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--surface);
            color: var(--text);
            font-size: 14px;
        }

        /* ── Sidebar ── */
        .sidebar {
            position: fixed; top:0; left:0;
            width: var(--sidebar-w);
            height: 100vh;
            background: linear-gradient(180deg, var(--blue-dark) 0%, var(--blue) 100%);
            display: flex; flex-direction: column;
            z-index: 100;
            overflow-y: auto;
        }

        .sidebar-logo {
            padding: 28px 24px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-logo h1 {
            font-size: 22px;
            font-weight: 900;
            color: #fff;
            letter-spacing: 1px;
        }

        .sidebar-logo span {
            font-size: 10px;
            color: rgba(255,255,255,0.5);
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .sidebar-section {
            padding: 16px 16px 8px;
            font-size: 10px;
            font-weight: 700;
            color: rgba(255,255,255,0.4);
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .sidebar-nav { flex:1; padding: 8px 12px; }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: 10px;
            color: rgba(255,255,255,0.75);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            transition: all 0.2s;
            margin-bottom: 2px;
        }

        .nav-item:hover, .nav-item.active {
            background: rgba(255,255,255,0.12);
            color: #fff;
        }

        .nav-item.active { font-weight: 700; }

        .nav-icon { width: 18px; height: 18px; flex-shrink: 0; }

        .nav-badge {
            margin-left: auto;
            background: var(--orange);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 10px;
        }

        .sidebar-footer {
            padding: 16px 12px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 14px;
            border-radius: 10px;
            background: rgba(255,255,255,0.08);
        }

        .admin-avatar {
            width: 36px; height: 36px;
            background: var(--orange);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 15px; color: #fff;
        }

        .admin-name { font-size: 13px; font-weight: 600; color: #fff; }
        .admin-role { font-size: 11px; color: rgba(255,255,255,0.5); }

        /* ── Layout principal ── */
        .main-wrap {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── Topbar ── */
        .topbar {
            background: var(--white);
            border-bottom: 1px solid var(--border);
            padding: 0 32px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
        }

        .topbar-title {
            font-size: 18px;
            font-weight: 800;
            color: var(--text);
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        /* ── Contenu ── */
        .content {
            padding: 32px;
            flex: 1;
        }

        /* ── Cards ── */
        .card {
            background: var(--white);
            border-radius: 16px;
            border: 1px solid var(--border);
            overflow: hidden;
        }

        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-title {
            font-size: 15px;
            font-weight: 700;
            color: var(--text);
        }

        .card-body { padding: 24px; }

        /* ── Stats Grid ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
        }

        .stat-card.blue::before  { background: var(--blue); }
        .stat-card.orange::before { background: var(--orange); }
        .stat-card.green::before { background: var(--success); }
        .stat-card.gold::before  { background: var(--gold); }

        .stat-icon {
            width: 44px; height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
            font-size: 20px;
        }

        .stat-icon.blue   { background: rgba(21,101,192,0.1); }
        .stat-icon.orange { background: rgba(255,109,0,0.1); }
        .stat-icon.green  { background: rgba(46,125,50,0.1); }
        .stat-icon.gold   { background: rgba(255,215,0,0.15); }

        .stat-value {
            font-size: 26px;
            font-weight: 900;
            color: var(--text);
            line-height: 1;
        }

        .stat-label {
            font-size: 12px;
            color: var(--text-sec);
            margin-top: 6px;
            font-weight: 500;
        }

        /* ── Tableau ── */
        .table-wrap { overflow-x: auto; }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            padding: 12px 16px;
            text-align: left;
            font-size: 11px;
            font-weight: 700;
            color: var(--text-sec);
            letter-spacing: 0.8px;
            text-transform: uppercase;
            border-bottom: 1px solid var(--border);
            background: var(--surface);
        }

        tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
            font-size: 13.5px;
            vertical-align: middle;
        }

        tbody tr:hover { background: rgba(21,101,192,0.03); }
        tbody tr:last-child td { border-bottom: none; }

        /* ── Badges ── */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge-blue    { background: rgba(21,101,192,0.1);  color: var(--blue); }
        .badge-orange  { background: rgba(255,109,0,0.1);   color: var(--orange); }
        .badge-green   { background: rgba(46,125,50,0.1);   color: var(--success); }
        .badge-red     { background: rgba(198,40,40,0.1);   color: var(--danger); }
        .badge-gold    { background: rgba(255,215,0,0.2);   color: #B8860B; }
        .badge-grey    { background: rgba(97,97,97,0.1);    color: var(--text-sec); }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-primary  { background: var(--blue);   color: #fff; }
        .btn-orange   { background: var(--orange);  color: #fff; }
        .btn-danger   { background: var(--danger);  color: #fff; }
        .btn-outline  { background: transparent; border: 1.5px solid var(--border); color: var(--text); }
        .btn-sm       { padding: 6px 12px; font-size: 12px; border-radius: 8px; }
        .btn:hover    { opacity: 0.88; transform: translateY(-1px); }

        /* ── Formulaires ── */
        .form-group { margin-bottom: 20px; }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text);
            margin-bottom: 7px;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
            background: var(--white);
            color: var(--text);
            transition: border-color 0.2s;
            outline: none;
        }

        input:focus, textarea:focus, select:focus {
            border-color: var(--blue);
            box-shadow: 0 0 0 3px rgba(21,101,192,0.1);
        }

        /* ── Alertes ── */
        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13.5px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success { background: rgba(46,125,50,0.1);  color: var(--success); border-left: 3px solid var(--success); }
        .alert-error   { background: rgba(198,40,40,0.1);  color: var(--danger);  border-left: 3px solid var(--danger); }
        .alert-warning { background: rgba(255,109,0,0.08); color: var(--orange);  border-left: 3px solid var(--orange); }
        .alert-info    { background: rgba(21,101,192,0.08);color: var(--blue);    border-left: 3px solid var(--blue); }

        /* ── Live indicator ── */
        .live-dot {
            width: 8px; height: 8px;
            background: #4CAF50;
            border-radius: 50%;
            display: inline-block;
            animation: pulse-dot 1.5s infinite;
        }

        @keyframes pulse-dot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50%       { opacity: 0.5; transform: scale(1.3); }
        }

        /* ── Toggle switch ── */
        .toggle {
            position: relative;
            width: 44px; height: 24px;
            cursor: pointer;
        }

        .toggle input { opacity: 0; width: 0; height: 0; }

        .slider {
            position: absolute; inset: 0;
            background: #ccc;
            border-radius: 24px;
            transition: 0.3s;
        }

        .slider::before {
            content: '';
            position: absolute;
            width: 18px; height: 18px;
            left: 3px; top: 3px;
            background: white;
            border-radius: 50%;
            transition: 0.3s;
        }

        input:checked + .slider { background: var(--blue); }
        input:checked + .slider::before { transform: translateX(20px); }

        /* ── Pagination ── */
        .pagination {
            display: flex;
            gap: 6px;
            justify-content: center;
            padding: 20px;
        }

        .pagination a, .pagination span {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px; height: 36px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            color: var(--text);
            background: var(--white);
            border: 1px solid var(--border);
        }

        .pagination .active {
            background: var(--blue);
            color: white;
            border-color: var(--blue);
        }

        /* ── Responsive ── */
        @media (max-width: 900px) {
            .sidebar { transform: translateX(-100%); }
            .main-wrap { margin-left: 0; }
        }
    </style>

    @stack('styles')
</head>
<body>

<!-- ════════════ SIDEBAR ════════════ -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <h1>🏆 jovlotoX</h1>
        <span>Panel Administrateur</span>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section">Principal</div>

        <a href="{{ route('admin.dashboard') }}"
           class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Dashboard
        </a>

        <div class="sidebar-section">Contenu</div>

        <a href="{{ route('admin.carousel.index') }}"
           class="nav-item {{ request()->routeIs('admin.carousel.*') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            Carrousel Accueil
        </a>

        <div class="sidebar-section">Algorithme</div>

        <a href="{{ route('admin.draws.today') }}"
           class="nav-item {{ request()->routeIs('admin.draws.today') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            Tirage du jour
        </a>

        <a href="{{ route('admin.draws.index') }}"
           class="nav-item {{ request()->routeIs('admin.draws.index') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Historique Tirages
        </a>

        <a href="{{ route('admin.virtual.index') }}"
           class="nav-item {{ request()->routeIs('admin.virtual.*') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Profils Virtuels
        </a>

        <div class="sidebar-section">Finances</div>

        <a href="{{ route('admin.users.index') }}"
           class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Utilisateurs
        </a>

        <a href="{{ route('admin.wallets.index') }}"
           class="nav-item {{ request()->routeIs('admin.wallets.index') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
            </svg>
            Wallets
        </a>

        <a href="{{ route('admin.wallets.transactions') }}"
           class="nav-item {{ request()->routeIs('admin.wallets.transactions') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
            </svg>
            Transactions
        </a>

        <a href="{{ route('admin.wallets.withdrawals') }}"
           class="nav-item {{ request()->routeIs('admin.wallets.withdrawals') ? 'active' : '' }}">
            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            Retraits en attente
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar">
                {{ strtoupper(substr(auth('admin')->user()->name, 0, 1)) }}
            </div>
            <div>
                <div class="admin-name">{{ auth('admin')->user()->name }}</div>
                <div class="admin-role">{{ ucfirst(auth('admin')->user()->role) }}</div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.logout') }}" style="margin-top:8px">
            @csrf
            <button type="submit" class="btn btn-outline btn-sm" style="width:100%; justify-content:center; margin-top:8px;">
                ← Déconnexion
            </button>
        </form>
    </div>
</aside>

<!-- ════════════ CONTENU PRINCIPAL ════════════ -->
<div class="main-wrap">
    <!-- Topbar -->
    <header class="topbar">
        <h2 class="topbar-title">@yield('title', 'Dashboard')</h2>
        <div class="topbar-right">
            <span style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text-sec)">
                <span class="live-dot"></span>
                Temps réel actif
            </span>
            <span style="font-size:13px;color:var(--text-sec)">
                {{ now()->format('d/m/Y · H:i') }}
            </span>
        </div>
    </header>

    <!-- Alertes flash -->
    <div style="padding: 0 32px; margin-top: 16px;">
        @if (session('success'))
            <div class="alert alert-success">✅ {{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">❌ {{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">
                ❌ {{ $errors->first() }}
            </div>
        @endif
    </div>

    <!-- Page content -->
    <main class="content">
        @yield('content')
    </main>
</div>

@stack('scripts')
</body>
</html>
