@extends('layouts.app')

@section('title', 'Projects — SprintLab')

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="page-title text-2xl font-bold text-slate-900">Projects</h1>
            <p class="muted mt-1 text-sm text-slate-500">
                @if (auth()->user()->hasRole(App\Enums\UserRole::Admin))
                    Showing all workspace projects.
                @elseif (auth()->user()->hasRole(App\Enums\UserRole::PM))
                    Showing projects you created or belong to.
                @else
                    Showing projects you belong to.
                @endif
            </p>
        </div>

        @can('create', App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                New project
            </a>
        @endcan
    </div>

    <div class="card overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" style="padding: 0;">
        @if ($projects->isEmpty())
            <div class="p-8">
                <p class="muted m-0 text-sm text-slate-500">No projects to display yet.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <th class="py-3 pl-6 pr-3">Key</th>
                            <th class="px-3 py-3">Name</th>
                            <th class="px-3 py-3">Profile</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-3 py-3">Members</th>
                            <th class="py-3 pl-3 pr-6">Created by</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($projects as $project)
                            @php
                                $profileBadgeClass = match ($project->profile) {
                                    App\Enums\ProjectProfile::Formal => 'badge-purple bg-purple-100 text-purple-800',
                                    App\Enums\ProjectProfile::Lite => 'badge-sky bg-sky-100 text-sky-800',
                                    App\Enums\ProjectProfile::Standard => 'badge bg-indigo-100 text-indigo-800',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="mono py-3 pl-6 pr-3 font-mono font-semibold">
                                    <a href="{{ route('projects.show', $project) }}" class="text-indigo-600 hover:underline">{{ $project->key }}</a>
                                </td>
                                <td class="px-3 py-3">
                                    <a href="{{ route('projects.show', $project) }}" class="font-semibold text-slate-900 hover:text-indigo-600">
                                        {{ $project->name }}
                                    </a>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="badge inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $profileBadgeClass }}">
                                        {{ $project->profile->label() }}
                                    </span>
                                    @if ($project->hasOverriddenProfile())
                                        <span
                                            class="badge badge-amber ml-1 inline-block whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800"
                                            title="Suggested: {{ $project->suggested_profile->label() }}"
                                        >
                                            Overridden
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <span class="badge inline-block whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $project->isActive() ? 'badge-green bg-green-100 text-green-800' : 'badge-slate bg-slate-200 text-slate-700' }}">
                                        {{ $project->status->label() }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-slate-700">{{ $project->members_count }}</td>
                                <td class="py-3 pl-3 pr-6 text-slate-700">{{ $project->creator->name }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
