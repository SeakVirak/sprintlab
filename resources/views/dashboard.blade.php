@extends('layouts.app')

@section('title', 'Dashboard — SprintLab')

@section('content')
    <div class="card rounded-xl border border-slate-200 bg-white p-7 shadow-sm">
        <h1 style="margin: 0 0 0.5rem; font-size: 1.5rem; font-weight: 700;">
            Welcome, {{ auth()->user()->name }}
        </h1>
        <p class="muted" style="margin: 0 0 1.25rem;">
            Signed in as <strong>{{ auth()->user()->email }}</strong>
            with role
            <span class="badge rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                {{ auth()->user()->role->label() }}
            </span>.
        </p>
        <p class="muted" style="margin: 0;">
            Projects, backlog, board, and sprints will be added in upcoming tickets.
        </p>
    </div>
@endsection
