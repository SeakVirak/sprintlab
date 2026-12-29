<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SprintLab')</title>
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

            window.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
                    function update() {
                        var dark = root.hasAttribute('data-theme');
                        var label = dark ? 'Switch to light mode' : 'Switch to dark mode';
                        button.setAttribute('aria-label', label);
                        button.setAttribute('title', label);
                    }

                    update();
                    button.addEventListener('click', function () {
                        var next = root.hasAttribute('data-theme') ? 'light' : 'dark';
                        apply(next);
                        update();
                    });
                });
            });
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased text-text bg-background min-h-svh">
    @auth
        <div class="app-shell flex flex-col min-h-svh lg:flex-row lg:min-h-[100svh]">

            <!-- Mobile menu toggle (fixed so it stays reachable while the sidebar is closed) -->
            <button id="toggle-sidebar" type="button" class="z-40 lg:hidden fixed left-4 top-4 flex h-9 items-center justify-center rounded-lg border border-border bg-card px-3 text-muted text-[13px] font-medium hover:bg-soft" aria-controls="sidebar" aria-expanded="false" aria-label="Show navigation menu">
                Menu
            </button>

            <!-- Sidebar: text-only navigation, fixed logo on top, scrollable navigation in the middle, fixed user block at the bottom -->
            <aside id="sidebar" class="z-30 fixed left-0 top-0 h-[100svh] w-[248px] bg-sidebar p-[20px_12px] shrink-0 transform -translate-x-full transition-transform duration-300 lg:static lg:sticky lg:top-0 lg:translate-x-0 lg:flex-shrink-0 lg:h-[100vh] lg:align-self-start lg:overflow-y-auto lg:relative lg:min-h-[100svh]" aria-label="Main navigation">
                <div class="flex flex-col h-full gap-[4px]">

                    <!-- Brand -->
                    <div class="flex items-center justify-between pb-[16px]">
                        <a href="{{ route('dashboard') }}" class="text-white text-[18px] font-bold no-underline">
                            SprintLab
                        </a>
                        <button data-theme-toggle type="button" class="flex h-[36px] w-[36px] items-center justify-center rounded-[10px] border border-[rgba(148,163,184,0.35)] bg-transparent text-[#C7D2FE] p-0" aria-label="Switch to dark mode" title="Switch to dark mode">
                            <span class="icon-moon flex items-center justify-center shrink-0"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg></span>
                            <span class="icon-sun flex items-center justify-center shrink-0"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></span>
                        </button>
                    </div>

                    <!-- Scrollable navigation -->
                    <nav class="flex-1 overflow-y-auto shrink-0" aria-label="Main navigation">
                        <ul role="list" class="space-y-[4px]">
                            <li>
                                <x-sidebar-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" label="Dashboard" />
                            </li>
                            <li>
                                <x-sidebar-link :href="route('projects.index')" :active="request()->routeIs('projects.index') || request()->routeIs('projects.create')" label="Projects" />
                            </li>
                            <li>
                                <x-sidebar-link
                                    :href="$currentProject ? route('projects.attention_feed', $currentProject) : route('projects.index') . '?select_project=1'"
                                    :active="request()->routeIs('projects.attention_feed')" label="Attention Feed" />
                            </li>

                            @if ($currentProject)
                                <li>
                                    <div class="text-[12px] text-[#A5B4FC] pt-[16px] pb-[4px]">
                                        {{ $currentProject->name }} ({{ $currentProject->key }})
                                    </div>
                                </li>
                                <li>
                                    <x-sidebar-link :href="route('projects.backlog', $currentProject)" :active="request()->routeIs('projects.backlog*')" label="Backlog" />
                                </li>
                                <li>
                                    <x-sidebar-link :href="route('projects.board', $currentProject)" :active="request()->routeIs('projects.board')" label="Board" />
                                </li>
                                @if ($currentProject->profile->usesSprints())
                                    <li>
                                        <x-sidebar-link :href="route('projects.sprints', $currentProject)" :active="request()->routeIs('projects.sprints*')" label="Sprints" />
                                    </li>
                                @endif
                                <li>
                                    <x-sidebar-link :href="route('projects.bug_reports.create', $currentProject)" :active="request()->routeIs('projects.bug_reports*')" label="Bug Reports" />
                                </li>
                            @endif
                        </ul>
                    </nav>

                    <!-- Divider above the user block -->
                    <div class="h-[1px] bg-white/13"></div>

                    <!-- User block (fixed bottom) -->
                    <div class="shrink-0 sticky bottom-0 bg-sidebar pt-3 pb-4">
                        <p class="text-white text-sm font-semibold">{{ auth()->user()->name }}</p>
                        <p class="text-[#A5B4FC] text-[12px] mt-1">{{ auth()->user()->role->label() }}</p>
                        <x-sidebar-link :href="route('logout')" method="POST" label="Log out" />
                    </div>
                </div>
            </aside>

            <div id="sidebar-backdrop" class="fixed inset-0 z-20 hidden lg:hidden bg-black/50 backdrop-blur-sm" aria-hidden="true"></div>

            <div class="flex-1 min-w-0 min-h-0">
                <main class="overflow-y-auto min-h-0 pt-8 pb-12 px-4 lg:px-6">
                    <div class="max-w-[1200px] mx-auto w-full">
                        @if (session('status'))
                            <div class="alert-success mb-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">
                                {{ session('status') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert-error mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                                @foreach ($errors->all() as $error)
                                    <div>{{ $error }}</div>
                                @endforeach
                            </div>
                        @endif

                        @yield('content')
                    </div>
                </main>
            </div>
        </div>

        <script>
            (function () {
                var toggle = document.getElementById('toggle-sidebar');
                var sidebar = document.getElementById('sidebar');
                var backdrop = document.getElementById('sidebar-backdrop');

                if (! toggle || ! sidebar || ! backdrop) return;

                function closeMenu() {
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.add('hidden');
                    toggle.setAttribute('aria-expanded', 'false');
                }

                toggle.addEventListener('click', function () {
                    var open = ! sidebar.classList.contains('-translate-x-full');
                    sidebar.classList.toggle('-translate-x-full');
                    backdrop.classList.toggle('hidden');
                    toggle.setAttribute('aria-expanded', String(open));
                });

                backdrop.addEventListener('click', closeMenu);
            })();
        </script>
    @else
        <main class="min-h-svh flex items-center justify-center px-4">
            @yield('content')
        </main>
    @endauth
</body>
</html>
