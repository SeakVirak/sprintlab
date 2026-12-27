@extends('layouts.app')

@section('title', "{$project->key} — {$project->name} — SprintLab")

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
                @php
                    $profileBadgeClass = match ($project->profile) {
                        App\Enums\ProjectProfile::Formal => 'badge-purple bg-purple-100 text-purple-800',
                        App\Enums\ProjectProfile::Lite => 'badge-sky bg-sky-100 text-sky-800',
                        App\Enums\ProjectProfile::Standard => 'badge bg-indigo-100 text-indigo-800',
                    };
                @endphp
                <span class="badge inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $profileBadgeClass }}">
                    {{ $project->profile->label() }}
                </span>
                @if ($project->hasOverriddenProfile())
                    <span class="badge badge-amber inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                        Overridden (suggested {{ $project->suggested_profile->label() }})
                    </span>
                @endif
            </div>
            <h1 class="page-title text-2xl font-bold text-slate-900">{{ $project->name }}</h1>
        </div>

        <div class="actions flex flex-wrap items-center gap-2">
            @can('activate', $project)
                @if ($project->isDraft())
                    <form method="POST" action="{{ route('projects.activate', $project) }}">
                        @csrf
                        <button type="submit" class="btn btn-success inline-flex items-center justify-center rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                            Activate project
                        </button>
                    </form>
                @endif
            @endcan

            @can('update', $project)
                <a href="{{ route('projects.edit', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Edit
                </a>
            @endcan

            <a href="{{ route('projects.index') }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                All projects
            </a>
            <a href="{{ route('projects.board', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Board
            </a>
            <a href="{{ route('projects.attention_feed', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Attention feed
            </a>

            @can('create', [App\Models\BugReport::class, $project])
                <a href="{{ route('projects.bug_reports.create', $project) }}" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Report bug
                </a>
            @endcan
        </div>
    </div>

    @include('projects._nav', ['project' => $project])

    @if ($errors->any())
        <div class="alert-error mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card mb-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-3 text-base font-bold text-slate-900">Overview</h2>
        <p class="mb-5 text-sm leading-relaxed text-slate-700">{{ $project->objective }}</p>

        <dl class="dl-grid grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Team size</dt>
                <dd class="mt-0.5 text-sm font-medium text-slate-900">{{ $project->team_size }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Duration</dt>
                <dd class="mt-0.5 text-sm font-medium text-slate-900">{{ $project->duration_weeks }} {{ $project->duration_weeks === 1 ? 'week' : 'weeks' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">External customer</dt>
                <dd class="mt-0.5 text-sm font-medium text-slate-900">{{ $project->has_external_customer ? 'Yes' : 'No' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Contract</dt>
                <dd class="mt-0.5 text-sm font-medium text-slate-900">{{ $project->has_contract ? 'Yes' : 'No' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Criticality</dt>
                <dd class="mt-0.5 text-sm font-medium text-slate-900">{{ $project->criticality->label() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created by</dt>
                <dd class="mt-0.5 text-sm font-medium text-slate-900">{{ $project->creator->name }}</dd>
            </div>
        </dl>
    </div>

    <div class="card mb-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-3 text-base font-bold text-slate-900">Profile &amp; suggestion</h2>
        <div class="callout mb-4 rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950">
            <strong>Suggested profile: {{ $project->suggested_profile->label() }}</strong>
            <div class="mt-1 text-xs text-indigo-900">{{ $suggestionReason }}</div>
        </div>

        <p class="muted mb-4 text-sm text-slate-600">
            Current profile: <strong class="font-semibold text-slate-900">{{ $project->profile->label() }}</strong> — {{ $project->profile->description() }}
        </p>

        @can('changeProfile', $project)
            <form method="POST" action="{{ route('projects.profile.update', $project) }}" class="actions flex flex-wrap items-center gap-2">
                @csrf
                @method('PATCH')
                <label for="profile_select" class="text-sm font-medium text-slate-700">Change profile:</label>
                <select id="profile_select" name="profile" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    @foreach ($profiles as $profile)
                        <option value="{{ $profile->value }}" @selected($project->profile === $profile)>
                            {{ $profile->label() }}
                        </option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-outline btn-sm rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Update profile
                </button>
            </form>
        @endcan
    </div>

    <div class="card mb-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-3 text-base font-bold text-slate-900">WIP limits</h2>
        <p class="mb-4 text-sm text-slate-600">
            Set the maximum number of items allowed in each board column. Leave blank for no limit.
            Columns over the limit are highlighted on the board.
        </p>

        @can('update', $project)
            <form method="POST" action="{{ route('projects.wip.update', $project) }}" class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                @csrf
                @method('PATCH')

                @foreach (['todo' => 'To do', 'in_progress' => 'In progress', 'review' => 'Review'] as $column => $label)
                    <div class="field">
                        <label for="wip_{{ $column }}" class="mb-1.5 block text-sm font-medium text-slate-700">{{ $label }}</label>
                        <input id="wip_{{ $column }}" name="{{ $column }}" type="number" min="0"
                            value="{{ old($column) ?? ($project->wip_limits[$column] ?? '') }}"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                @endforeach

                <div class="col-span-4 actions">
                    <button type="submit" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Save WIP limits
                    </button>
                </div>
            </form>
        @else
            <div class="text-sm text-slate-600">
                Current limits:
                <ul class="list-disc list-inside mt-1 text-sm text-slate-500">
                    @foreach (($project->wip_limits ?? []) as $column => $limit)
                        <li>{{ ucfirst(str_replace('_', ' ', $column)) }}: {{ $limit ?? 'No limit' }}</li>
                    @endforeach
                </ul>
            </div>
        @endcan
    </div>

    <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-3 text-base font-bold text-slate-900">Team members ({{ $project->members->count() }})</h2>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th class="py-2.5 pr-3">Name</th>
                        <th class="px-3 py-2.5">Email</th>
                        <th class="px-3 py-2.5">Role</th>
                        @can('manageMembers', $project)
                            <th class="py-2.5 pl-3 text-right">Action</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach ($project->members as $member)
                        <tr>
                            <td class="py-2.5 pr-3 font-medium text-slate-900">
                                {{ $member->name }}
                                @if ($member->id === $project->created_by)
                                    <span class="badge badge-slate ml-1.5 inline-block rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Creator</span>
                                @endif
                            </td>
                            <td class="muted px-3 py-2.5 text-slate-500">{{ $member->email }}</td>
                            <td class="px-3 py-2.5">
                                <span class="badge inline-block rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-semibold text-indigo-800">
                                    {{ $member->role->label() }}
                                </span>
                            </td>
                            @can('manageMembers', $project)
                                <td class="py-2.5 pl-3 text-right">
                                    @if ($member->id !== $project->created_by)
                                        <form method="POST" action="{{ route('projects.members.destroy', [$project, $member]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger-outline btn-sm rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-50">
                                                Remove
                                            </button>
                                        </form>
                                    @else
                                        <span class="muted text-slate-400">—</span>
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
                    <label for="user_id" class="text-sm font-medium text-slate-700">Add member:</label>
                    <select id="user_id" name="user_id" required class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        @foreach ($availableUsers as $user)
                            <option value="{{ $user->id }}">
                                {{ $user->name }} ({{ $user->role->label() }})
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary-inline btn-sm rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                        Add
                    </button>
                </form>
            @endif
        @endcan
    </div>
@endsection
