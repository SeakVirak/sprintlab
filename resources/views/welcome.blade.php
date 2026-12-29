<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SprintLab — Project planning for teams</title>
    <script>
        (function () {
            var root = document.documentElement;
            var KEY = 'sprintlab-theme';
            var DARK = 'dark';

            function apply(theme) {
                if (theme === DARK) {
                    root.setAttribute('data-theme', DARK);
                } else {
                    root.removeAttribute('data-theme');
                }
                root.style.colorScheme = theme;
                try {
                    localStorage.setItem(KEY, theme);
                } catch (e) {}
            }

            (function init() {
                var stored = null;
                try {
                    stored = localStorage.getItem(KEY);
                } catch (e) {}
                var theme = stored || (window.matchMedia('(prefers-color-scheme: dark)').matches
                    ? DARK
                    : 'light');
                apply(theme);
            })();
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased text-text bg-background">

    <header class="border-b border-border bg-card">
        <div class="max-w-7xl mx-auto px-4 lg:px-6">
            <div class="flex h-16 items-center justify-between">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-base font-bold text-text">
                    <svg class="w-5 h-5 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2">
                        <path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z" />
                    </svg>
                    SprintLab
                </a>
                <div class="flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                            Sign in
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <main>
        <section class="py-12 lg:py-24">
            <div class="max-w-4xl mx-auto px-4 lg:px-6 text-center">
                @auth
                    <p class="badge-pill inline-block rounded-full border border-border bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted mb-6">
                        Welcome back, {{ auth()->user()->name }}
                    </p>
                @endauth
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Plan, track, ship.</h1>
                <p class="mt-4 text-lg text-muted max-w-2xl mx-auto">
                    Organize backlogs, plan sprints, run Kanban boards, and track bugs — all in one place.
                </p>
                <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-3">
                    @auth
                        <a href="{{ route('projects.index') }}" class="rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                            Open projects
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                            Sign in
                        </a>
                    @endauth
                </div>
            </div>
        </section>

        <section class="border-y border-border bg-card">
            <div class="max-w-7xl mx-auto px-4 lg:px-6 py-16 lg:py-24">
                <div class="max-w-3xl mx-auto text-center mb-12">
                    <h2 class="text-2xl font-bold text-text">Everything a team needs to ship</h2>
                    <p class="mt-3 text-muted">Backlog, board, sprints, and bug reports for every project.</p>
                </div>

                <ul class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4" role="list">
                    <li class="p-6 rounded-xl border border-border">
                        <div class="w-9 h-9 rounded-lg bg-soft flex items-center justify-center mb-4 text-muted">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                        </div>
                        <h3 class="text-base font-semibold text-text mb-1">Backlog</h3>
                        <p class="text-sm text-muted">Prioritize work and keep the team focused on what matters next.</p>
                    </li>
                    <li class="p-6 rounded-xl border border-border">
                        <div class="w-9 h-9 rounded-lg bg-soft flex items-center justify-center mb-4 text-muted">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a1 1 0 011-1h3a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1V6zM14 6a1 1 0 011-1h3a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1V6zM4 16a1 1 0 011-1h3a1 1 0 011 1v3a1 1 0 01-1 1H5a1 1 0 01-1-1v-3zM14 16a1 1 0 011-1h3a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-3z" />
                            </svg>
                        </div>
                        <h3 class="text-base font-semibold text-text mb-1">Board</h3>
                        <p class="text-sm text-muted">Visualize work across columns and drag items from to-do to done.</p>
                    </li>
                    <li class="p-6 rounded-xl border border-border">
                        <div class="w-9 h-9 rounded-lg bg-soft flex items-center justify-center mb-4 text-muted">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="text-base font-semibold text-text mb-1">Sprints</h3>
                        <p class="text-sm text-muted">Time-box work into sprints with goals, dates, and capacity planning.</p>
                    </li>
                    <li class="p-6 rounded-xl border border-border">
                        <div class="w-9 h-9 rounded-lg bg-soft flex items-center justify-center mb-4 text-muted">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 class="text-base font-semibold text-text mb-1">Bug reports</h3>
                        <p class="text-sm text-muted">Capture, prioritize, and track bugs until they're resolved.</p>
                    </li>
                </ul>
            </div>
        </section>
    </main>

    <footer class="border-t border-border bg-card">
        <div class="max-w-7xl mx-auto px-4 lg:px-6 flex flex-col lg:flex-row items-center justify-between gap-3 py-8 text-sm text-muted">
            <span>SprintLab v{{ app()->version() }}</span>
            <div class="flex items-center gap-4">
                <a href="https://laravel.com/docs" target="_blank" rel="noopener noreferrer" class="hover:text-muted">Documentation</a>
                <a href="https://github.com/laravel/framework/blob/13.x/CHANGELOG.md" target="_blank" rel="noopener noreferrer" class="hover:text-muted">Changelog</a>
            </div>
        </div>
    </footer>

</body>
</html>
