@extends('layouts.app')

@section('title', "{{ $project->key }} — Sprints — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="actions mb-1.5 flex flex-wrap items-center gap-2">
                <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                    {{ $project->key }}
                </span>
                <span class="badge inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $project->isActive() ? 'badge-green bg-green-100 text-green-800' : 'badge-slate bg-slate-200 text-slate-700' }}">
                    {{ $project->status->label() }}
                </span>
            </div>
            <h1 class="page-title text-2xl font-bold text-slate-900">{{ $project->name }} — Sprints</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            @can('update', $project)
                @if ($project->profile->value !== 'lite')
                    <a href="{{ route('projects.sprints.create', $project) }}" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        New sprint
                    </a>
                @endif
            @endcan
            <a href="{{ route('projects.show', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to overview
            </a>
        </div>
    </div>

    @include('projects._nav', ['project' => $project])

    @if (session('status'))
        <div class="alert-success mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert-error mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-base font-bold text-slate-900">Sprints</h2>

        @if ($sprints->isEmpty())
            <div class="p-8 text-center">
                <p class="muted text-sm text-slate-500">
                    No sprints yet.
                    @can('update', $project)
                        @if ($project->profile->value !== 'lite')
                            <a href="{{ route('projects.sprints.create', $project) }}" class="font-medium text-indigo-600 hover:underline">Create one.</a>
                        @endif
                    @endcan
                </p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-3 py-3">Name</th>
                            <th class="px-3 py-3">Goal</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">Dates</th>
                            <th class="px-3 py-3 text-right">Items</th>
                            <th class="px-3 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($sprints as $sprint)
            @php
                                $statusBadge = match ($sprint->status) {
                                    \App\Enums\SprintStatus::Planned => 'badge-slate bg-slate-100 text-slate-800',
                                    \App\Enums\SprintStatus::Active => 'badge-blue bg-blue-100 text-blue-800',
                                    \App\Enums\SprintStatus::Completed => 'badge-green bg-green-100 text-green-800',
                                };
                            @endphp
                            <tr>
                                <td class="px-3 py-3 font-medium text-slate-900">{{ $sprint->name }}</td>
                                <td class="px-3 py-3 text-slate-600">{{ $sprint->goal ?? '<span class="muted text-slate-400">—</span>' }}</td>
                                <td class="px-3 py-3">
                                    <span class="badge inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusBadge }}">{{ $sprint->status->label() }}</span>
                                </td>
                                <td class="px-3 py-3 text-slate-600">{{ $sprint->start_date }} → {{ $sprint->end_date }}</td>
                                <td class="px-3 py-3 text-right">{{ $sprint->items->count() }}</td>
                                <td class="px-3 py-3 text-right">
                                    <a href="{{ route('projects.sprints.show', [$project, $sprint]) }}" class="text-sm text-indigo-600 hover:underline">View</a>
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
