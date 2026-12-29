<nav class="tabs mb-5 flex gap-1 border-b border-border" aria-label="Project navigation">
    <a
        href="{{ route('projects.show', $project) }}"
        class="tab -mb-px border-b-2 px-3.5 py-2 text-sm {{ request()->routeIs('projects.show') ? 'tab-active border-indigo-600 font-semibold text-indigo-600' : 'border-transparent font-medium text-muted hover:text-text' }}"
    >
        Overview
    </a>

    @if ($project->usesSprints())
        <a
            href="{{ route('projects.sprints', $project) }}"
            class="tab -mb-px border-b-2 px-3.5 py-2 text-sm {{ request()->routeIs('projects.sprints') ? 'tab-active border-indigo-600 font-semibold text-indigo-600' : 'border-transparent font-medium text-muted hover:text-text' }}"
        >
            Sprints
        </a>
    @endif

    <a
        href="{{ route('projects.backlog', $project) }}"
        class="tab -mb-px border-b-2 px-3.5 py-2 text-sm {{ request()->routeIs('projects.backlog*') ? 'tab-active border-indigo-600 font-semibold text-indigo-600' : 'border-transparent font-medium text-muted hover:text-text' }}"
    >
        Backlog
    </a>

    <a
        href="{{ route('projects.board', $project) }}"
        class="tab -mb-px border-b-2 px-3.5 py-2 text-sm {{ request()->routeIs('projects.board') ? 'tab-active border-indigo-600 font-semibold text-indigo-600' : 'border-transparent font-medium text-muted hover:text-text' }}"
    >
        Board
    </a>
</nav>
