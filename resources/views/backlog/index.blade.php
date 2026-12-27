@extends('layouts.app')

@section('title', "{{ $project->key }} — Backlog — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                {{ $project->key }}
            </span>
            <h1 class="page-title text-2xl font-bold text-slate-900">Backlog</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            @can('backlog.create', $project)
                <button type="button" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700" data-action="open-new-item">
                    New item
                </button>
            @endcan
            <a href="{{ route('projects.show', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to project
            </a>
            <a href="{{ route('projects.board', $project) }}" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                View board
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

    <!-- New item form (hidden by default) -->
    @can('backlog.create', $project)
        <div class="card mb-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm" id="new-item-card" style="display: none;">
            <h2 class="mb-3 text-base font-bold text-slate-900">New backlog item</h2>

            <form method="POST" action="{{ route('projects.backlog.store', $project) }}" id="new-item-form" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="field">
                        <label for="type" class="mb-1.5 block text-sm font-medium text-slate-700">Type</label>
                        <select id="type" name="type" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach (App\Enums\ItemType::cases() as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="priority" class="mb-1.5 block text-sm font-medium text-slate-700">Priority</label>
                        <select id="priority" name="priority" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach (App\Enums\ItemPriority::cases() as $priority)
                                <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">Title</label>
                    <input id="title" name="title" type="text" maxlength="200" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div class="field">
                    <label for="description" class="mb-1.5 block text-sm font-medium text-slate-700">Description</label>
                    <textarea id="description" name="description" rows="3" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>

                <div class="field">
                    <label for="acceptance_criteria" class="mb-1.5 block text-sm font-medium text-slate-700">Acceptance criteria</label>
                    <textarea id="acceptance_criteria" name="acceptance_criteria" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="field">
                        <label for="story_points" class="mb-1.5 block text-sm font-medium text-slate-700">Story points</label>
                        <input id="story_points" name="story_points" type="number" min="0" max="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div class="field">
                        <label for="assignee_id" class="mb-1.5 block text-sm font-medium text-slate-700">Assignee</label>
                        <select id="assignee_id" name="assignee_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">Unassigned</option>
                            @foreach ($project->members as $member)
                                <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->role->label() }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="parent_id" class="mb-1.5 block text-sm font-medium text-slate-700">Parent epic</label>
                        <select id="parent_id" name="parent_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">None</option>
                            @foreach ($items->where('type', App\Enums\ItemType::Epic->value) as $epic)
                                <option value="{{ $epic->id }}">{{ $epic->key }} — {{ $epic->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="actions flex flex-wrap items-center gap-3 pt-1">
                    <button type="submit" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Create item
                    </button>
                    <button type="button" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" data-action="close-new-item">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    @endcan

    <!-- Backlog item list (drag-and-drop sortable) -->
    <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between mb-4">
            <div>
                <h2 class="mb-1 text-base font-bold text-slate-900">Items ({{ $items->count() }})</h2>
                <p class="muted text-sm text-slate-500">Drag rows to reorder. Order is saved automatically.</p>
            </div>
        </div>

        @if ($items->isEmpty())
            <div class="p-8 text-center">
                <p class="muted text-sm text-slate-500">No backlog items yet. @can('backlog.create', $project)Create one<a href="#" data-action="open-new-item" class="font-medium text-indigo-600 hover:underline">.</a>@endcan</p>
            </div>
        @else
            <table id="backlog-table" class="w-full border-collapse text-left text-sm" data-url="{{ route('projects.backlog.reorder', $project) }}">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <th class="py-3 pl-3 pr-2 w-8 text-center">#</th>
                        <th class="px-3 py-3">Key</th>
                        <th class="px-3 py-3">Type</th>
                        <th class="px-3 py-3">Title</th>
                        <th class="px-3 py-3">Priority</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-3 py-3">Assignee</th>
                        <th class="px-3 py-3">Story points</th>
                        <th class="px-3 py-3">Parent epic</th>
                        @can('backlog.update', $project)
                            <th class="py-3 pl-3 text-right">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200" data-sortable="backlog-items">
                    @foreach ($items as $item)
                        <tr data-item-id="{{ $item->id }}" class="hover:bg-slate-50 cursor-grab active:cursor-grabbing">
                            <td class="py-3 pl-3 pr-2 text-center font-mono text-xs text-slate-400">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3 font-mono font-semibold">{{ $item->key }}</td>
                            <td class="px-3 py-3">
                                <span class="badge inline-block rounded-full px-2 py-0.5 text-xs font-semibold
                                    {{ $item->type === App\Enums\ItemType::Epic ? 'badge-purple bg-purple-100 text-purple-800' : '' }}
                                    {{ $item->type === App\Enums\ItemType::Story ? 'badge-blue bg-blue-100 text-blue-800' : '' }}
                                    {{ $item->type === App\Enums\ItemType::Task ? 'badge-slate bg-slate-100 text-slate-800' : '' }}
                                    {{ $item->type === App\Enums\ItemType::Bug ? 'badge-red bg-red-100 text-red-800' : '' }}"
                                >
                                    {{ $item->type->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3 font-medium text-slate-900">{{ $item->title }}</td>
                            <td class="px-3 py-3">
                                <span class="badge inline-block rounded-full px-2 py-0.5 text-xs font-semibold
                                    {{ $item->priority === App\Enums\ItemPriority::Critical ? 'badge-red bg-red-100 text-red-800' : '' }}
                                    {{ $item->priority === App\Enums\ItemPriority::High ? 'badge-orange bg-orange-100 text-orange-800' : '' }}
                                    {{ $item->priority === App\Enums\ItemPriority::Medium ? 'badge-amber bg-amber-100 text-amber-800' : '' }}
                                    {{ $item->priority === App\Enums\ItemPriority::Low ? 'badge-green bg-green-100 text-green-800' : '' }}"
                                >
                                    {{ $item->priority->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="badge inline-block rounded-full px-2 py-0.5 text-xs font-semibold
                                    {{ $item->status === App\Enums\ItemStatus::Done ? 'badge-green bg-green-100 text-green-800' : '' }}
                                    {{ $item->status === App\Enums\ItemStatus::InProgress ? 'badge-blue bg-blue-100 text-blue-800' : '' }}
                                    {{ $item->status === App\Enums\ItemStatus::Review ? 'badge-amber bg-amber-100 text-amber-800' : '' }}
                                    {{ $item->status === App\Enums\ItemStatus::Todo ? 'badge-slate bg-slate-100 text-slate-800' : '' }}"
                                >
                                    {{ $item->status->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                {{ $item->assignee ? $item->assignee->name : '<span class="muted text-slate-400">—</span>' }}
                            </td>
                            <td class="px-3 py-3">{{ $item->story_points ?? '<span class="muted text-slate-400">—</span>' }}</td>
                            <td class="px-3 py-3">{{ $item->parent ? $item->parent->key : '<span class="muted text-slate-400">—</span>' }}</td>
                            @can('backlog.update', $project)
                                <td class="py-3 pl-3 text-right">
                                    <a href="{{ route('projects.backlog.update', [$project, $item]) }}" class="text-sm text-indigo-600 hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('projects.backlog.destroy', [$project, $item]) }}" class="inline-block" onsubmit="return confirm('Delete this backlog item?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm text-red-600 hover:underline">Delete</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    <script>
        (function () {
            var table = document.getElementById('backlog-table');
            if (! table) return;

            var tbody = table.querySelector('tbody');
            var url = table.dataset.url;

            var sortable = new Sortable(tbody, {
                animation: 150,
                handle: false,
                ghostClass: 'bg-indigo-50',
                onEnd: function (evt) {
                    var rows = tbody.querySelectorAll('tr[data-item-id]');
                    var orderedIds = Array.from(rows).map(function (row) {
                        return parseInt(row.dataset.itemId, 10);
                    });

                    fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({ items: orderedIds }),
                    }).then(function (response) {
                        if (! response.ok) {
                            // Revert visually on failure
                            sortable.sort(evt.oldIndex >= 0 ? Array.from(rows).map(function (r) { return r.dataset.itemId; }) : orderedIds);
                            alert('Failed to save order.');
                        }
                    });
                },
            });
        })();

        // New item form toggle
        var openBtn = document.querySelector('[data-action="open-new-item"]');
        var closeBtn = document.querySelector('[data-action="close-new-item"]');
        var card = document.getElementById('new-item-card');

        if (openBtn && card) {
            openBtn.addEventListener('click', function () {
                card.style.display = '';
            });
        }

        if (closeBtn && card) {
            closeBtn.addEventListener('click', function () {
                card.style.display = 'none';
            });
        }
    </script>
@endsection
