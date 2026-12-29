@extends('layouts.app')

@section('title', "{$project->key} — {$project->name} — SprintLab")

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <div class="actions mb-2 flex flex-wrap items-center gap-2">
                <span class="badge-pill rounded-full bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted">
                    {{ $project->key }}
                </span>
                <span class="badge-pill inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $project->isActive() ? 'bg-green-100 text-green-800' : 'bg-soft text-muted' }}">
                    {{ $project->status->label() }}
                </span>
                @php
                    $profileBadgeClass = match ($project->profile) {
                        App\Enums\ProjectProfile::Formal => 'bg-purple-100 text-purple-800',
                        App\Enums\ProjectProfile::Lite => 'bg-sky-100 text-sky-800',
                        App\Enums\ProjectProfile::Standard => 'bg-indigo-100 text-indigo-800',
                    };
                @endphp
                <span class="badge-pill inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $profileBadgeClass }}">
                    {{ $project->profile->label() }}
                </span>
                @if ($project->hasOverriddenProfile())
                    <span class="badge-pill inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800" title="Suggested: {{ $project->suggested_profile->label() }}">
                        Overridden (suggested {{ $project->suggested_profile->label() }})
                    </span>
                @endif
            </div>
            <h1 class="page-title">{{ $project->name }}</h1>
        </div>

        <div class="actions flex flex-wrap items-center gap-2">
            @can('activate', $project)
                @if ($project->isDraft())
                    <form method="POST" action="{{ route('projects.activate', $project) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-700">
                            Activate project
                        </button>
                    </form>
                @endif
            @endcan

            @can('update', $project)
                <a href="{{ route('projects.edit', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                    Edit
                </a>
            @endcan

            <a href="{{ route('projects.index') }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                All projects
            </a>
            <a href="{{ route('projects.board', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                Board
            </a>
            @if ($project->profile->usesSprints())
                <a href="{{ route('projects.sprints', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                    Sprints
                </a>
            @endif
            <a href="{{ route('projects.attention_feed', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                Attention feed
            </a>

            @can('create', [App\Models\BugReport::class, $project])
                <a href="{{ route('projects.bug_reports.create', $project) }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                    Report bug
                </a>
            @endcan
        </div>
    </div>

    <div class="card mb-6 rounded-xl border border-border bg-card p-6 shadow-sm">
        <h2 class="mb-3 text-base font-bold text-text">Overview</h2>
        <p class="mb-5 text-sm leading-relaxed text-muted">{{ $project->objective }}</p>

        <dl class="dl-grid grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Team size</dt>
                <dd class="mt-0.5 text-sm font-medium text-text">{{ $project->team_size }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Duration</dt>
                <dd class="mt-0.5 text-sm font-medium text-text">{{ $project->duration_weeks }} {{ $project->duration_weeks === 1 ? 'week' : 'weeks' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">External customer</dt>
                <dd class="mt-0.5 text-sm font-medium text-text">{{ $project->has_external_customer ? 'Yes' : 'No' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Contract</dt>
                <dd class="mt-0.5 text-sm font-medium text-text">{{ $project->has_contract ? 'Yes' : 'No' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Criticality</dt>
                <dd class="mt-0.5 text-sm font-medium text-text">{{ $project->criticality->label() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-muted">Created by</dt>
                <dd class="mt-0.5 text-sm font-medium text-text">{{ $project->creator->name }}</dd>
            </div>
        </dl>
    </div>

    <div class="card mb-6 rounded-xl border border-border bg-card p-6 shadow-sm">
        <h2 class="mb-3 text-base font-bold text-text">Profile &amp; suggestion</h2>
        <div class="callout mb-4 rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950">
            <strong>Suggested profile: {{ $project->suggested_profile->label() }}</strong>
            <div class="mt-1 text-xs text-indigo-900">{{ $suggestionReason }}</div>
        </div>

        <p class="muted mb-4 text-sm text-muted">
            Current profile: <strong class="font-semibold text-text">{{ $project->profile->label() }}</strong> — {{ $project->profile->description() }}
        </p>

        @can('changeProfile', $project)
            <form method="POST" action="{{ route('projects.profile.update', $project) }}" class="actions flex flex-wrap items-center gap-2">
                @csrf
                @method('PATCH')
                <label for="profile_select" class="text-sm font-medium text-muted">Change profile:</label>
                <select id="profile_select" name="profile" class="rounded-lg border border-border bg-input px-2.5 py-1.5 text-sm focus:border-primary">
                    @foreach ($profiles as $profile)
                        <option value="{{ $profile->value }}" @selected($project->profile === $profile)>
                            {{ $profile->label() }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg border border-border bg-input px-3 py-1.5 text-xs font-semibold text-muted shadow-sm hover:bg-soft">
                    Update profile
                </button>
            </form>
        @endcan
    </div>

    <div class="card mb-6 rounded-xl border border-border bg-card p-6 shadow-sm">
        <h2 class="mb-3 text-base font-bold text-text">WIP limits</h2>
        <p class="mb-4 text-sm text-muted">
            Set the maximum number of items allowed in each board column. Leave blank for no limit.
            Columns over the limit are highlighted on the board.
        </p>

        @can('update', $project)
            <form method="POST" action="{{ route('projects.wip.update', $project) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                @csrf
                @method('PATCH')

                @foreach (['todo' => 'To do', 'in_progress' => 'In progress', 'review' => 'Review'] as $column => $label)
                    <div class="field">
                        <label for="wip_{{ $column }}" class="mb-1.5 block text-sm font-medium text-muted">{{ $label }}</label>
                        <input id="wip_{{ $column }}" name="{{ $column }}" type="number" min="0"
                            value="{{ old($column) ?? ($project->wip_limits[$column] ?? '') }}"
                            class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                    </div>
                @endforeach

                <div class="col-span-4 actions">
                    <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                        Save WIP limits
                    </button>
                </div>
            </form>
        @else
            <div class="text-sm text-muted">
                Current limits:
                <ul class="list-disc list-inside mt-1 text-sm text-muted">
                    @foreach (($project->wip_limits ?? []) as $column => $limit)
                        <li>{{ ucfirst(str_replace('_', ' ', $column)) }}: {{ $limit ?? 'No limit' }}</li>
                    @endforeach
                </ul>
            </div>
        @endcan
    </div>

    <div class="card rounded-xl border border-border bg-card p-6 shadow-sm">
        <h2 class="mb-3 text-base font-bold text-text">Team members ({{ $project->members->count() }})</h2>

        <div class="overflow-x-auto">
            <table class="data-table w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-border">
                        <th class="pr-3">Name</th>
                        <th class="px-3">Email</th>
                        <th class="px-3">Role</th>
                        @can('manageMembers', $project)
                            <th class="pl-3 text-right">Action</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach ($project->members as $member)
                        <tr>
                            <td class="pr-3 font-medium text-text">
                                {{ $member->name }}
                                @if ($member->id === $project->created_by)
                                    <span class="badge-pill ml-1.5 inline-block rounded-full bg-soft px-2 py-0.5 text-xs font-semibold text-muted">Creator</span>
                                @endif
                            </td>
                            <td class="px-3 text-muted">{{ $member->email }}</td>
                            <td class="px-3">
                                <span class="badge-pill inline-block rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                                    {{ $member->role->label() }}
                                </span>
                            </td>
                            @can('manageMembers', $project)
                                <td class="pl-3 text-right">
                                    @if ($member->id !== $project->created_by)
                                        <form method="POST" action="{{ route('projects.members.destroy', [$project, $member]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-red-600 shadow-sm hover:bg-red-50 rounded-lg px-2.5 py-1 border border-transparent hover:border-transparent">
                                                Remove
                                            </button>
                                        </form>
                                    @else
                                        <span class="muted text-muted">—</span>
                                    @endif
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @can('manageMembers', $project)
            @if ($availableUsers->isNotEmpty())
                <form method="POST" action="{{ route('projects.members.store', $project) }}" class="actions mt-4 flex flex-wrap items-center gap-2">
                    @csrf
                    <label for="user_id" class="text-sm font-medium text-muted">Add member:</label>
                    <select id="user_id" name="user_id" required class="rounded-lg border border-border bg-input px-2.5 py-1.5 text-sm focus:border-primary">
                        @foreach ($availableUsers as $user)
                            <option value="{{ $user->id }}">
                                {{ $user->name }} ({{ $user->role->label() }})
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-primary-hover">
                        Add
                    </button>
                </form>
            @endif
        @endcan
    </div>
@endsection
