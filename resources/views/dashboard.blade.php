@extends('layouts.app')

@section('title', 'Dashboard — SprintLab')

@section('content')
    @php
        use App\Enums\UserRole;

        $user = auth()->user();
        $hour = now()->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        $projects = App\Models\Project::query()
            ->visibleTo($user)
            ->withCount('members')
            ->latest()
            ->get();

        $totalProjects = $projects->count();
        $activeProjects = $projects->filter(fn ($project) => $project->isActive())->count();
        $draftProjects = $projects->filter(fn ($project) => $project->isDraft())->count();
    @endphp

    <div class="page-header mb-8 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="page-title">{{ $greeting }}, {{ $user->name }}</h1>
            <p class="muted text-sm text-muted">
                {{ $user->role->label() }} role &middot; {{ $totalProjects }} project{{ $totalProjects !== 1 ? 's' : '' }} in your workspace
            </p>
        </div>

        @can('create', App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                New project
            </a>
        @endcan
    </div>

    <h2 class="mb-6 text-[11px] font-semibold uppercase tracking-wider text-muted">Summary</h2>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
        <div class="card p-6">
            <p class="mb-2 text-sm text-muted">Total projects</p>
            <p class="text-2xl font-bold text-text">{{ $totalProjects }}</p>
        </div>
        <div class="card p-6">
            <p class="mb-2 text-sm text-muted">Active</p>
            <p class="text-2xl font-bold text-text">{{ $activeProjects }}</p>
        </div>
        <div class="card p-6">
            <p class="mb-2 text-sm text-muted">Draft</p>
            <p class="text-2xl font-bold text-text">{{ $draftProjects }}</p>
        </div>
    </div>

    @if ($projects->isEmpty())
        <div class="rounded-xl border border-border bg-card p-8 shadow-sm empty-state">
            <h2 class="mb-2 text-base font-bold text-text">No projects yet</h2>
            <p class="mb-4 text-sm text-muted">Create your first project to start tracking backlog items, sprints, and bugs.</p>
            @can('create', App\Models\Project::class)
                <a href="{{ route('projects.create') }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                    Create project
                </a>
            @endcan
        </div>
    @else
        <h2 class="mb-6 text-[11px] font-semibold uppercase tracking-wider text-muted">Your projects</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($projects as $project)
                @php
                    $profileClass = match ($project->profile) {
                        App\Enums\ProjectProfile::Formal => 'bg-purple-100 text-purple-800',
                        App\Enums\ProjectProfile::Lite => 'bg-sky-100 text-sky-800',
                        default => 'bg-indigo-100 text-indigo-800',
                    };
                @endphp

                <a href="{{ route('projects.show', $project) }}" class="group card flex flex-col h-full transition-colors hover:border-primary hover:shadow-md">
                    <div class="flex items-center justify-between mb-3">
                        <span class="badge-pill rounded-full bg-soft px-2.5 py-0.5 text-xs font-mono font-semibold text-muted shrink-0">
                            {{ $project->key }}
                        </span>
                        <span class="badge-pill {{ $project->isActive() ? 'bg-green-100 text-green-800' : 'bg-soft text-muted' }} shrink-0">
                            {{ $project->status->label() }}
                        </span>
                    </div>

                    <h3 class="mb-1 text-base font-semibold text-text group-hover:text-primary">{{ $project->name }}</h3>

                    <p class="mb-4 text-sm text-muted line-clamp-2 flex-1">{{ $project->objective }}</p>

                    <span class="badge-pill mt-auto inline-block shrink-0 {{ $profileClass }}">
                        {{ $project->profile->label() }}
                    </span>
                </a>
            @endforeach
        </div>
    @endif
@endsection
