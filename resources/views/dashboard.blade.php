@extends('layouts.app')

@section('title', 'Dashboard — SprintLab')

@section('content')
    <div class="card rounded-xl border border-slate-200 bg-white p-7 shadow-sm">
        <h1 class="page-title mb-2 text-2xl font-bold text-slate-900">
            Welcome, {{ auth()->user()->name }}
        </h1>
        <p class="muted mb-5 text-sm text-slate-500">
            Signed in as <strong class="font-semibold text-slate-700">{{ auth()->user()->email }}</strong>
            with role
            <span class="badge inline-block rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                {{ auth()->user()->role->label() }}
            </span>.
        </p>

        <div class="actions flex flex-wrap items-center gap-3">
            <a href="{{ route('projects.index') }}" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                View projects
            </a>
            @can('create', App\Models\Project::class)
                <a href="{{ route('projects.create') }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    New project
                </a>
            @endcan
        </div>
    </div>
@endsection
