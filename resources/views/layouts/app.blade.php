<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SprintLab')</title>
    @if (file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <style>
            *, *::before, *::after { box-sizing: border-box; }
            body { margin: 0; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; background: #f8fafc; color: #0f172a; line-height: 1.5; }
            a { color: #4f46e5; text-decoration: none; }
            a:hover { text-decoration: underline; }
            .nav { display: flex; align-items: center; justify-content: space-between; padding: 0.875rem 1.5rem; background: #ffffff; border-bottom: 1px solid #e2e8f0; gap: 1rem; }
            .nav-left { display: flex; align-items: center; gap: 1.25rem; }
            .nav-links { display: flex; align-items: center; gap: 0.5rem; font-size: 0.875rem; }
            .nav-link { color: #475569; font-weight: 500; padding: 0.3rem 0.65rem; border-radius: 0.375rem; }
            .nav-link:hover, .nav-link-active { color: #0f172a; background: #f1f5f9; text-decoration: none; }
            .brand { font-weight: 700; font-size: 1.125rem; color: #0f172a; text-decoration: none; }
            .brand:hover { text-decoration: none; }
            .nav-right { display: flex; align-items: center; gap: 0.75rem; font-size: 0.875rem; }
            .badge { display: inline-block; padding: 0.125rem 0.55rem; border-radius: 9999px; background: #e0e7ff; color: #3730a3; font-size: 0.75rem; font-weight: 600; white-space: nowrap; }
            .badge-slate { background: #e2e8f0; color: #334155; }
            .badge-green { background: #dcfce7; color: #166534; }
            .badge-amber { background: #fef3c7; color: #92400e; }
            .badge-purple { background: #f3e8ff; color: #6b21a8; }
            .badge-sky { background: #e0f2fe; color: #075985; }
            .container { max-width: 64rem; margin: 2.25rem auto; padding: 0 1.25rem; }
            .card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1.5rem 1.75rem; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05); margin-bottom: 1.25rem; }
            .card-narrow { max-width: 26rem; margin: 4rem auto; }
            .page-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; margin-bottom: 1.25rem; flex-wrap: wrap; }
            .page-title { margin: 0; font-size: 1.5rem; font-weight: 700; }
            .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.5rem 1rem; border-radius: 0.5rem; border: 1px solid transparent; font-size: 0.875rem; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; }
            .btn:hover { text-decoration: none; }
            .btn-sm { padding: 0.35rem 0.7rem; font-size: 0.8125rem; }
            .btn-primary { width: 100%; background: #4f46e5; color: #ffffff; }
            .btn-primary-inline { background: #4f46e5; color: #ffffff; }
            .btn-primary:hover, .btn-primary-inline:hover { background: #4338ca; }
            .btn-success { background: #16a34a; color: #ffffff; }
            .btn-success:hover { background: #15803d; }
            .btn-outline { background: #ffffff; color: #334155; border-color: #cbd5e1; }
            .btn-outline:hover { background: #f1f5f9; }
            .btn-danger-outline { background: #ffffff; color: #b91c1c; border-color: #fecaca; }
            .btn-danger-outline:hover { background: #fef2f2; }
            .field { margin-bottom: 1rem; }
            .field label { display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500; color: #334155; }
            .field input[type="email"], .field input[type="password"], .field input[type="text"], .field input[type="number"], .field select, .field textarea { width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.9375rem; font-family: inherit; background: #ffffff; }
            .field input:focus, .field select:focus, .field textarea:focus { outline: 2px solid #6366f1; outline-offset: 1px; border-color: #6366f1; }
            .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
            .checkbox-row { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.25rem; font-size: 0.875rem; color: #475569; }
            .alert-error { margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.875rem; }
            .alert-success { margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 0.5rem; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 0.875rem; }
            .callout { padding: 1rem; border-radius: 0.5rem; background: #eef2ff; border: 1px solid #c7d2fe; color: #1e1b4b; margin-bottom: 1rem; font-size: 0.875rem; }
            .tabs { display: flex; gap: 0.25rem; border-bottom: 1px solid #e2e8f0; margin-bottom: 1.25rem; }
            .tab { padding: 0.5rem 0.9rem; font-size: 0.875rem; font-weight: 500; color: #64748b; border-bottom: 2px solid transparent; margin-bottom: -1px; }
            .tab:hover { color: #0f172a; text-decoration: none; }
            .tab-active { color: #4f46e5; border-bottom-color: #4f46e5; font-weight: 600; }
            table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
            th, td { text-align: left; padding: 0.75rem 0.625rem; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
            th { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; font-weight: 600; }
            .dl-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 1rem; margin: 0; }
            .dl-grid dt { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; font-weight: 600; margin-bottom: 0.2rem; }
            .dl-grid dd { margin: 0; font-size: 0.9375rem; color: #0f172a; }
            .muted { color: #64748b; font-size: 0.875rem; }
            .actions { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
            .mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-weight: 600; }
            @media (max-width: 640px) { .grid-2 { grid-template-columns: 1fr; } .nav { flex-wrap: wrap; } }
        </style>
    @endif
</head>
<body class="bg-slate-50 text-slate-900 antialiased">
    @auth
        <header class="nav flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-3.5">
            <div class="nav-left flex items-center gap-5">
                <a href="{{ route('dashboard') }}" class="brand text-lg font-bold text-slate-900">SprintLab</a>
                <nav class="nav-links flex items-center gap-2 text-sm" aria-label="Main navigation">
                    <a
                        href="{{ route('dashboard') }}"
                        class="nav-link rounded-md px-2.5 py-1 font-medium {{ request()->routeIs('dashboard') ? 'nav-link-active bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    >
                        Dashboard
                    </a>
                    <a
                        href="{{ route('projects.index') }}"
                        class="nav-link rounded-md px-2.5 py-1 font-medium {{ request()->routeIs('projects.*') ? 'nav-link-active bg-slate-100 text-slate-900' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                    >
                        Projects
                    </a>
                </nav>
            </div>
            <div class="nav-right flex items-center gap-3 text-sm">
                <span class="text-slate-700">{{ auth()->user()->name }}</span>
                <span class="badge inline-block rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                    {{ auth()->user()->role->label() }}
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Log out
                    </button>
                </form>
            </div>
        </header>
    @endauth

    <main class="container mx-auto max-w-5xl px-5 py-9">
        @if (session('status'))
            <div class="alert-success mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
