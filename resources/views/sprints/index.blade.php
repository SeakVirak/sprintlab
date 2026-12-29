@extends('layouts.app')

@section('title', "{{ $project->key }} — Sprints — SprintLab")

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge-pill rounded-full bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted">
                {{ $project->key }}
            </span>
            <h1 class="page-title">{{ $project->name }} — Sprints</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            @can('update', $project)
                @if ($project->profile->value !== 'lite')
                    <a href="{{ route('projects.sprints.create', $project) }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                        New sprint
                    </a>
                @endif
            @endcan
            <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                Back to overview
            </a>
        </div>
    </div>

    <div class="card rounded-xl border border-border bg-card p-6 shadow-sm">
        <h2 class="mb-4 text-base font-bold text-text">Sprints</h2>

        @if ($sprints->isEmpty())
            <div class="p-8 text-center empty-state">
                <p class="text-sm text-muted">
                    No sprints yet.
                    @can('update', $project)
                        @if ($project->profile->value !== 'lite')
                            <a href="{{ route('projects.sprints.create', $project) }}" class="font-medium text-primary hover:underline">Create one.</a>
                        @endif
                    @endcan
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-soft">
                            <th class="px-3">Name</th>
                            <th class="px-3">Goal</th>
                            <th class="px-3">Status</th>
                            <th class="px-3">Dates</th>
                            <th class="px-3 text-right">Items</th>
                            <th class="px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($sprints as $sprint)
                            @php
                                $statusBadge = match ($sprint->status) {
                                    \App\Enums\SprintStatus::Planned => 'bg-soft text-text',
                                    \App\Enums\SprintStatus::Active => 'bg-blue-100 text-blue-800',
                                    \App\Enums\SprintStatus::Completed => 'bg-green-100 text-green-800',
                                };
                            @endphp
                            <tr>
                                <td class="px-3 py-3 font-medium text-text">{{ $sprint->name }}</td>
                                <td class="px-3 py-3 text-muted">{{ $sprint->goal ?? '<span class="muted text-muted">—</span>' }}</td>
                                <td class="px-3 py-3">
                                    <span class="badge-pill inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusBadge }}">{{ $sprint->status->label() }}</span>
                                </td>
                                <td class="px-3 py-3 text-muted">{{ $sprint->start_date }} → {{ $sprint->end_date }}</td>
                                <td class="px-3 py-3 text-right">{{ $sprint->items->count() }}</td>
                                <td class="px-3 py-3 text-right">
                                    <a href="{{ route('projects.sprints.show', [$project, $sprint]) }}" class="text-sm text-primary hover:underline">View</a>
                                    @if ($sprint->isPlanned())
                                        <form method="POST" action="{{ route('projects.sprints.destroy', [$project, $sprint]) }}" class="inline-block" onsubmit="return confirm('Delete this sprint? Its items will return to the top of the backlog.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm text-red-600 hover:underline ml-2">Delete</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
