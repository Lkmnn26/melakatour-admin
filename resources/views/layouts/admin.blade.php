<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') - MelakaTour</title>
    <style>
        :root{--primary:#1E88E5;--secondary:#42A5F5;--light:#E3F2FD;--orange:#FF7043;--bg:#F5FAFF;--text:#12324A;--white:#FFFFFF;--soft:#F1F5F9;--grey:#64748B;--success:#22C55E;--warning:#F59E0B;--danger:#EF4444;--line:#dbeafe}
        *{box-sizing:border-box}body{margin:0;font-family:Arial,Helvetica,sans-serif;background:var(--bg);color:var(--text)}a{color:inherit;text-decoration:none}
        .shell{min-height:100vh;display:grid;grid-template-columns:260px 1fr}.sidebar{background:var(--white);border-right:1px solid var(--line);padding:22px;position:sticky;top:0;height:100vh}.brand{display:flex;align-items:center;gap:12px;margin-bottom:28px}.mark{width:42px;height:42px;border-radius:8px;background:var(--primary);color:#fff;display:grid;place-items:center;font-weight:700}.brand strong{display:block;font-size:18px}.brand span{display:block;color:var(--grey);font-size:12px;margin-top:3px}
        .nav{display:grid;gap:8px}.nav a,.logout{display:flex;align-items:center;gap:10px;padding:11px 12px;border-radius:8px;color:var(--text);border:0;background:transparent;font:inherit;cursor:pointer;width:100%;text-align:left}.nav a:hover,.logout:hover,.nav .active{background:var(--light);color:var(--primary)}.logout{color:var(--danger);margin-top:8px}
        .main{min-width:0}.topbar{height:72px;background:var(--white);border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 28px}.topbar h1{font-size:24px;margin:0}.user{color:var(--grey);font-size:14px}.content{padding:28px}
        .alert{border-radius:8px;padding:12px 14px;margin-bottom:18px}.alert.success{background:#ecfdf5;color:#166534}.alert.error{background:#fef2f2;color:#991b1b}
        .toolbar{display:flex;justify-content:space-between;gap:14px;align-items:center;margin-bottom:18px;flex-wrap:wrap}.btn{border:0;border-radius:8px;background:var(--primary);color:#fff;padding:10px 14px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px}.btn.secondary{background:var(--soft);color:var(--text)}.btn.danger{background:var(--danger)}.btn.orange{background:var(--orange)}.btn.small{padding:7px 10px;font-size:13px}.btn:hover{filter:brightness(.95)}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px}.card{background:var(--white);border:1px solid var(--line);border-radius:8px;padding:18px;box-shadow:0 8px 26px rgba(18,50,74,.06)}.metric{font-size:30px;font-weight:800;margin-top:8px}.muted{color:var(--grey);font-size:14px}
        .table-wrap{background:var(--white);border:1px solid var(--line);border-radius:8px;overflow:auto}table{width:100%;border-collapse:collapse;min-width:780px}th,td{padding:13px 14px;border-bottom:1px solid #e2e8f0;text-align:left;vertical-align:top}th{background:var(--soft);font-size:13px;color:var(--grey)}tr:last-child td{border-bottom:0}
        form.inline{display:inline}.actions{display:flex;gap:8px;flex-wrap:wrap}.filter{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.form{background:var(--white);border:1px solid var(--line);border-radius:8px;padding:20px;max-width:900px}.fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.field.full{grid-column:1 / -1}label{display:block;font-weight:700;margin-bottom:7px}input,select,textarea{width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:10px 12px;font:inherit;color:var(--text);background:#fff}textarea{min-height:120px;resize:vertical}.error-text{color:var(--danger);font-size:13px;margin-top:5px}
        .badge{border-radius:999px;padding:5px 10px;font-size:12px;font-weight:700;display:inline-flex}.badge.active,.badge.approved{background:#dcfce7;color:#166534}.badge.offline{background:#e2e8f0;color:#475569}.badge.delayed{background:#ffedd5;color:#9a3412}.badge.pending{background:#fef3c7;color:#92400e}.badge.rejected{background:#fee2e2;color:#991b1b}.badge.inactive{background:#e2e8f0;color:#475569}
        @media (max-width:860px){.shell{grid-template-columns:1fr}.sidebar{position:static;height:auto}.nav{grid-template-columns:repeat(2,minmax(0,1fr))}.topbar{padding:18px;height:auto;align-items:flex-start;gap:10px;flex-direction:column}.content{padding:18px}.fields{grid-template-columns:1fr}}
    </style>
</head>
<body>
    <div class="shell">
        <aside class="sidebar">
            <div class="brand"><div class="mark">MT</div><div><strong>MelakaTour</strong><span>Admin Backend</span></div></div>
            <nav class="nav">
    <a
        class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"
        href="{{ route('admin.dashboard') }}"
    >
        Dashboard
    </a>

    <a
        class="{{ request()->routeIs('admin.attractions.*') ? 'active' : '' }}"
        href="{{ route('admin.attractions.index') }}"
    >
        Manage Attractions
    </a>

    <a
        class="{{ request()->routeIs('admin.buses.*') ? 'active' : '' }}"
        href="{{ route('admin.buses.index') }}"
    >
        Manage Buses
    </a>

    <a
    href="{{ route('admin.routes.index') }}"
    class="{{
        request()->routeIs('admin.routes.*')
            ? 'active'
            : ''
    }}"
>
    Bus Routes
</a>

    <a
        class="{{ request()->routeIs('admin.drivers.*') ? 'active' : '' }}"
        href="{{ route('admin.drivers.index') }}"
    >
        Manage Drivers
    </a>

    <a
        class="{{ request()->routeIs('admin.applications.*') ? 'active' : '' }}"
        href="{{ route('admin.applications.index') }}"
    >
        Driver Applications
    </a>

    <a
        class="{{ request()->routeIs('admin.bus-stops.*') ? 'active' : '' }}"
        href="{{ route('admin.bus-stops.index') }}"
    >
        Manage Bus Stops
    </a>

    <a
        class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}"
        href="{{ route('admin.users.index') }}"
    >
        Manage Users
    </a>

    <a
        class="{{ request()->routeIs('admin.planners.*') ? 'active' : '' }}"
        href="{{ route('admin.planners.index') }}"
    >
        Planner Overview
    </a>

    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf

        <button class="logout" type="submit">
            Logout
        </button>
    </form>
</nav>
        </aside>
        <main class="main">
            <header class="topbar">
                <h1>@yield('title', 'Dashboard')</h1>
                <div class="user">{{ session('admin.username') }} &middot; {{ session('admin.email') }}</div>
            </header>
            <section class="content">
                @if (session('success'))<div class="alert success">{{ session('success') }}</div>@endif
                @if ($errors->any())<div class="alert error">{{ $errors->first() }}</div>@endif
                @yield('content')
            </section>
        </main>
    </div>
</body>
</html>
