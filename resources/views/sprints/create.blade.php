@extends('layouts.app')

@php
use App\Enums\SprintStatus;
@endphp

@section('title', "New Sprint — {{ $project->key }} — SprintLab")

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge-pill inline-block rounded-full border border-border bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted">
                {{ $project->key }}
            </span>
            <h1 class="page-title">New Sprint</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.sprints', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                Back to sprints
            </a>
        </div>
    </div>

    @include('projects._nav', ['project' => $project])

    @if (session('status'))
        <div class="alert-success mb-4 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800" role="status">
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

    <div class="card rounded-xl border border-border bg-card p-6 shadow-sm">
        <h2 class="mb-4 text-base font-bold text-text">Create sprint</h2>

        <form method="POST" action="{{ route('projects.sprints.store', $project) }}" class="space-y-4">
            @csrf

            <div class="field">
                <label for="name" class="mb-1.5 block text-sm font-medium text-muted">Name</label>
                <input id="name" name="name" type="text" maxlength="160" required class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
            </div>

            <div class="field">
                <label for="goal" class="mb-1.5 block text-sm font-medium text-muted">Goal</label>
                <textarea id="goal" name="goal" rows="3" class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"></textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="start_date" class="mb-1.5 block text-sm font-medium text-muted">Start date</label>
                    <input id="start_date" name="start_date" type="date" required class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                </div>

                <div class="field">
                    <label for="end_date" class="mb-1.5 block text-sm font-medium text-muted">End date</label>
                    <input id="end_date" name="end_date" type="date" required class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                </div>
            </div>

            <div class="actions flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                    Create sprint
                </button>
                <a href="{{ route('projects.sprints', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                    Cancel
                </a>
            </div>
        </form>
    </div>
@endsection
