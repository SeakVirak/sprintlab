@extends('layouts.app')

@section('title', "Start Sprint — {{ $sprint->name }} — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                {{ $project->key }}
            </span>
            <h1 class="page-title text-2xl font-bold text-slate-900">Start Sprint</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.sprints.show', [$project, $sprint]) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to sprint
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
        <h2 class="mb-1 text-base font-bold text-slate-900">Start sprint: {{ $sprint->name }}</h2>
        <p class="muted mb-4 text-sm text-slate-600">Review the checklist before starting. Capacity is typed by the PM.</p>

        <form method="POST" action="{{ route('projects.sprints.start.store', [$project, $sprint]) }}" class="space-y-5">
            @csrf

            <div class="callout rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950">
                <strong>Checklist:</strong>
                <ul class="list-disc list-inside mt-2 text-sm text-indigo-900">
                    <li>{{ $goalSet ? '✓' : '✗' }} Goal is set</li>
                    <li>{{ $unassignedCount === 0 ? '✓' : '✗' }} All {{ $sprint->items->count() }} item{{ $sprint->items->count() !== 1 ? 's' : '' }} have an assignee ({{ $unassignedCount }} without)</li>
                    <li>{{ $itemPoints <= 0 ? '✓' : '?' }} Story points total: {{ $itemPoints }}</li>
                </ul>
            </div>

            <div class="field">
                <label for="capacity_points" class="mb-1.5 block text-sm font-medium text-slate-700">Capacity (story points)</label>
                <input id="capacity_points" name="capacity_points" type="number" min="0" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <p class="muted mt-1 text-xs text-slate-500">Total points of items: {{ $itemPoints }}</p>
            </div>

            @if ($itemPoints > 0)
                <div class="field">
                    <label for="capacity_note" class="mb-1.5 block text-sm font-medium text-slate-700">Capacity note</label>
                    <textarea id="capacity_note" name="capacity_note" rows="2" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    <p class="muted mt-1 text-xs text-slate-500">Required if points exceed capacity.</p>
                </div>
            @endif

            <div class="actions flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Start sprint
                </button>
                <a href="{{ route('projects.sprints.show', [$project, $sprint]) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection
