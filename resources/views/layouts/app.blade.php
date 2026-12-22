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
            .nav { display: flex; align-items: center; justify-content: space-between; padding: 0.875rem 1.5rem; background: #ffffff; border-bottom: 1px solid #e2e8f0; }
            .brand { font-weight: 700; font-size: 1.125rem; color: #0f172a; text-decoration: none; }
            .nav-right { display: flex; align-items: center; gap: 0.75rem; font-size: 0.875rem; }
            .badge { display: inline-block; padding: 0.125rem 0.5rem; border-radius: 9999px; background: #e0e7ff; color: #3730a3; font-size: 0.75rem; font-weight: 600; }
            .container { max-width: 64rem; margin: 2.5rem auto; padding: 0 1.25rem; }
            .card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1.75rem; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05); }
            .card-narrow { max-width: 26rem; margin: 4rem auto; }
            .btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.5rem 1rem; border-radius: 0.5rem; border: 1px solid transparent; font-size: 0.875rem; font-weight: 600; cursor: pointer; }
            .btn-primary { width: 100%; background: #4f46e5; color: #ffffff; }
            .btn-primary:hover { background: #4338ca; }
            .btn-outline { background: #ffffff; color: #334155; border-color: #cbd5e1; }
            .btn-outline:hover { background: #f1f5f9; }
            .field { margin-bottom: 1rem; }
            .field label { display: block; margin-bottom: 0.375rem; font-size: 0.875rem; font-weight: 500; color: #334155; }
            .field input[type="email"], .field input[type="password"] { width: 100%; padding: 0.5rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; font-size: 0.9375rem; }
            .field input:focus { outline: 2px solid #6366f1; outline-offset: 1px; border-color: #6366f1; }
            .checkbox-row { display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.25rem; font-size: 0.875rem; color: #475569; }
            .alert-error { margin-bottom: 1rem; padding: 0.75rem; border-radius: 0.5rem; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 0.875rem; }
            .muted { color: #64748b; font-size: 0.875rem; }
        </style>
    @endif
</head>
<body>
    @auth
        <header class="nav flex items-center justify-between border-b border-slate-200 bg-white px-6 py-3.5">
            <a href="{{ route('dashboard') }}" class="brand font-bold text-slate-900">SprintLab</a>
            <div class="nav-right flex items-center gap-3 text-sm">
                <span class="text-slate-700">{{ auth()->user()->name }}</span>
                <span class="badge rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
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

    <main class="container mx-auto max-w-5xl px-5 py-10">
        @yield('content')
    </main>
</body>
</html>
