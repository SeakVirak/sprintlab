@extends('layouts.app')

@section('title', "Sprints — {$project->key} — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="actions mb-1.5 flex flex-wrap items-center gap-2">
                <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                    {{ $project->key }}
                </span>
                <span class="badge inline-block rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                    {{ $project->profile->label() }}
                </span>
            </div>
            <h1 class="page-title text-2xl font-bold text-slate-900">{{ $project->name }} — Sprints</h1>
        </div>
        <a href="{{ route('projects.show', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Back to overview
        </a>
    </div>

    @include('projects._nav', ['project' => $project])

    <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-2 text-base font-bold text-slate-900">Sprints</h2>
        <p class="muted m-0 text-sm text-slate-500">
            This project uses the <strong class="font-semibold text-slate-700">{{ $project->profile->label() }}</strong> profile, so Sprints are enabled.
            Sprint creation, start/complete checklists, and backlog assignment will be added in an upcoming ticket.
        </p>
    </div>
@endsection
