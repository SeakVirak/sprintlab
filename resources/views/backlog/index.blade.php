@extends('layouts.app')

@section('title', "{{ $project->key }} — Backlog — SprintLab")

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge-pill rounded-full bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted">
                {{ $project->key }}
            </span>
            <h1 class="page-title">Backlog</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            @can('backlog.create', $project)
                <button type="button" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover" data-action="open-new-item">
                    New item
                </button>
            @endcan
            <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                Back to project
            </a>
            <a href="{{ route('projects.board', $project) }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                View board
            </a>
        </div>
    </div>

    @can('backlog.create', $project)
        <div class="card mb-6 rounded-xl border border-border bg-card p-6 shadow-sm" id="new-item-card" style="display: none;">
            <h2 class="mb-3 text-base font-bold text-text">New backlog item</h2>

            <form method="POST" action="{{ route('projects.backlog.store', $project) }}" id="new-item-form" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="field">
                        <label for="type" class="mb-1.5 block text-sm font-medium text-muted">Type</label>
                        <select id="type" name="type" required class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                            @foreach (App\Enums\ItemType::cases() as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="priority" class="mb-1.5 block text-sm font-medium text-muted">Priority</label>
                        <select id="priority" name="priority" required class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                            @foreach (App\Enums\ItemPriority::cases() as $priority)
                                <option value="{{ $priority->value }}">{{ $priority->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label for="title" class="mb-1.5 block text-sm font-medium text-muted">Title</label>
                    <input id="title" name="title" type="text" maxlength="200" required class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                </div>

                <div class="field">
                    <label for="description" class="mb-1.5 block text-sm font-medium text-muted">Description</label>
                    <textarea id="description" name="description" rows="3" required class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"></textarea>
                </div>

                <div class="field">
                    <label for="acceptance_criteria" class="mb-1.5 block text-sm font-medium text-muted">Acceptance criteria</label>
                    <textarea id="acceptance_criteria" name="acceptance_criteria" rows="3" class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"></textarea>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="field">
                        <label for="story_points" class="mb-1.5 block text-sm font-medium text-muted">Story points</label>
                        <input id="story_points" name="story_points" type="number" min="0" max="1000" class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                    </div>

                    <div class="field">
                        <label for="assignee_id" class="mb-1.5 block text-sm font-medium text-muted">Assignee</label>
                        <select id="assignee_id" name="assignee_id" class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                            <option value="">Unassigned</option>
                            @foreach ($project->members as $member)
                                <option value="{{ $member->id }}">{{ $member->name }} ({{ $member->role->label() }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="parent_id" class="mb-1.5 block text-sm font-medium text-muted">Parent epic</label>
                        <select id="parent_id" name="parent_id" class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary">
                            <option value="">None</option>
                            @foreach ($items->where('type', App\Enums\ItemType::Epic->value) as $epic)
                                <option value="{{ $epic->id }}">{{ $epic->key }} — {{ $epic->title }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="actions flex flex-wrap items-center gap-3 pt-1">
                    <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                        Create item
                    </button>
                    <button type="button" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft" data-action="close-new-item">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    @endcan

    <div class="card rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between mb-4">
            <div>
                <h2 class="mb-1 text-base font-bold text-text">Items ({{ $items->count() }})</h2>
                <p class="muted text-sm text-muted">Drag rows to reorder. Order is saved automatically.</p>
            </div>
        </div>

        @if ($items->isEmpty())
            <div class="p-8 text-center empty-state">
                <p class="text-sm text-muted">No backlog items yet. @can('backlog.create', $project)Create one<a href="#" data-action="open-new-item" class="font-medium text-primary hover:underline">.</a>@endcan</p>
            </div>
        @else
            <table id="backlog-table" class="data-table w-full text-left text-sm" data-url="{{ route('projects.backlog.reorder', $project) }}">
                <thead>
                    <tr class="border-b border-border bg-soft">
                        <th class="pl-3 pr-2 w-8 text-center">#</th>
                        <th class="px-3">Key</th>
                        <th class="px-3">Type</th>
                        <th class="px-3">Title</th>
                        <th class="px-3">Priority</th>
                        <th class="px-3">Status</th>
                        <th class="px-3">Assignee</th>
                        <th class="px-3">Story points</th>
                        <th class="px-3">Parent epic</th>
                        @can('backlog.update', $project)
                            <th class="pl-3 text-right">Actions</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y" data-sortable="backlog-items">
                    @foreach ($items as $item)
                        @php
                            $typeClass = match ($item->type) {
                                App\Enums\ItemType::Epic => 'bg-purple-100 text-purple-800',
                                App\Enums\ItemType::Story => 'bg-blue-100 text-blue-800',
                                App\Enums\ItemType::Task => 'bg-soft text-text',
                                App\Enums\ItemType::Bug => 'bg-red-100 text-red-800',
                            };
                            $priorityClass = match ($item->priority) {
                                App\Enums\ItemPriority::Critical => 'bg-red-100 text-red-800',
                                App\Enums\ItemPriority::High => 'bg-orange-100 text-orange-800',
                                App\Enums\ItemPriority::Medium => 'bg-amber-100 text-amber-800',
                                App\Enums\ItemPriority::Low => 'bg-green-100 text-green-800',
                            };
                            $statusClass = match ($item->status) {
                                App\Enums\ItemStatus::Done => 'bg-green-100 text-green-800',
                                App\Enums\ItemStatus::InProgress => 'bg-blue-100 text-blue-800',
                                App\Enums\ItemStatus::Review => 'bg-amber-100 text-amber-800',
                                App\Enums\ItemStatus::Todo => 'bg-soft text-text',
                            };
                        @endphp
                        <tr data-item-id="{{ $item->id }}" class="hover:bg-soft cursor-grab active:cursor-grabbing">
                            <td class="py-3 pl-3 pr-2 text-center font-mono text-xs text-muted">{{ $loop->iteration }}</td>
                            <td class="px-3 py-3 font-mono font-semibold">{{ $item->key }}</td>
                            <td class="px-3 py-3">
                                <span class="badge-pill inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $typeClass }}">
                                    {{ $item->type->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3 font-medium text-text">{{ $item->title }}</td>
                            <td class="px-3 py-3">
                                <span class="badge-pill inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $priorityClass }}">
                                    {{ $item->priority->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                <span class="badge-pill inline-block rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusClass }}">
                                    {{ $item->status->label() }}
                                </span>
                            </td>
                            <td class="px-3 py-3">
                                {{ $item->assignee ? $item->assignee->name : '<span class="muted text-muted">—</span>' }}
                            </td>
                            <td class="px-3 py-3">{{ $item->story_points ?? '<span class="muted text-muted">—</span>' }}</td>
                            <td class="px-3 py-3">{{ $item->parent ? $item->parent->key : '<span class="muted text-muted">—</span>' }}</td>
                            @can('backlog.update', $project)
                                <td class="py-3 pl-3 text-right">
                                    <a href="{{ route('projects.backlog.update', [$project, $item]) }}" class="text-sm text-primary hover:underline">Edit</a>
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
                            sortable.sort(evt.oldIndex >= 0 ? Array.from(rows).map(function (r) { return r.dataset.itemId; }) : orderedIds);
                            alert('Failed to save order.');
                        }
                    });
                },
            });
        })();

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
