@extends('layouts.app')

@section('title', 'Projects — SprintLab')

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="page-title">Projects</h1>
            <p class="muted text-sm text-muted">
                @if (auth()->user()->hasRole(App\Enums\UserRole::Admin))
                    Showing all workspace projects.
                @elseif (auth()->user()->hasRole(App\Enums\UserRole::PM))
                    Showing projects you created or belong to.
                @else
                    Showing projects you belong to.
                @endif
            </p>
        </div>

        @can('create', App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                New project
            </a>
        @endcan
    </div>

    <div class="rounded-xl border border-border bg-card shadow-sm overflow-hidden">
        @if ($projects->isEmpty())
            <div class="p-8 text-center empty-state">
                <h2 class="mb-2 text-base font-bold text-text">No projects to display yet.</h2>
                <p class="mb-4 text-sm text-muted">
                    There are no projects to display.
                    @can('create', App\Models\Project::class)
                        Create your first
                        <a href="{{ route('projects.create') }}" class="font-medium text-primary hover:underline">project</a>.
                    @endcan
                </p>
            </div>
        @else
            <div class="projects-grid p-6">
                @foreach ($projects as $project)
                    @php
                        $profileBadgeClass = match ($project->profile) {
                            App\Enums\ProjectProfile::Formal => 'bg-purple-100 text-purple-800',
                            App\Enums\ProjectProfile::Lite => 'bg-sky-100 text-sky-800',
                            App\Enums\ProjectProfile::Standard => 'bg-indigo-100 text-indigo-800',
                        };
                    @endphp
                    <a href="{{ route('projects.show', $project) }}" class="project-card block no-underline">
                        <div class="project-card-body">
                            <div class="project-card-header">
                                <span class="project-card-key text-project-key">{{ $project->key }}</span>
                                <span class="ml-auto text-xs font-semibold text-muted">{{ $project->status->label() }}</span>
                            </div>
                            <h3 class="project-card-name">{{ $project->name }}</h3>
                            <p class="project-card-objective">{{ $project->objective }}</p>
                            <div class="project-card-meta">
                                <span class="project-card-meta-item">
                                    <span class="badge-pill inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $profileBadgeClass }}">
                                        {{ $project->profile->label() }}
                                    </span>
                                    @if ($project->hasOverriddenProfile())
                                        <span class="badge-pill badge-amber ml-1 inline-block whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800" title="Suggested: {{ $project->suggested_profile->label() }}">
                                            Overridden
                                        </span>
                                    @endif
                                </span>
                                <span class="project-card-meta-item">{{ $project->members_count }} member{{ $project->members_count !== 1 ? 's' : '' }}</span>
                                <span class="project-card-meta-item">Updated {{ $project->updated_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endsection
