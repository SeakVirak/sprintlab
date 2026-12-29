@extends('layouts.app')

@php
use App\Enums\ItemStatus;
use App\Enums\SprintStatus;
@endphp

@section('title', "{{ $sprint->name }} — {{ $project->key }} — SprintLab")

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge-pill rounded-full bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted">
                {{ $project->key }}
            </span>
            <span class="badge-pill inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold @php echo match ($sprint->status) { SprintStatus::Planned => 'bg-soft text-text', SprintStatus::Active => 'bg-blue-100 text-blue-800', SprintStatus::Completed => 'bg-green-100 text-green-800' }; @endphp">
                {{ $sprint->status->label() }}
            </span>
            <h1 class="page-title">{{ $sprint->name }}</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.sprints', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                Back to sprints
            </a>
            @can('update', $project)
                @if ($project->profile->value !== 'lite' && $sprint->isPlanned())
                    <form method="POST" action="{{ route('projects.sprints.start', [$project, $sprint]) }}" class="inline-block" onsubmit="return confirm('Start this sprint? You will set capacity and review the checklist.');">
                        @csrf
                        <button type="submit" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-700">
                            Start sprint
                        </button>
                    </form>
                @elseif ($project->profile->value !== 'lite' && $sprint->isActive())
                    <form method="POST" action="{{ route('projects.sprints.complete', [$project, $sprint]) }}" class="inline-block" onsubmit="return confirm('Complete this sprint? Choose next sprint or backlog for each unfinished item.');">
                        @csrf
                        <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                            Complete sprint
                        </button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <div class="card rounded-xl border border-border bg-card p-6 shadow-sm mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-text">Sprint items ({{ $sprint->items->count() }})</h2>
                    @if ($sprint->isPlanned())
                        <button type="button" class="text-xs rounded-lg bg-primary px-2.5 py-1.5 text-white shadow-sm hover:bg-primary-hover" onclick="document.getElementById('add-items').scrollIntoView();">
                            Add items
                        </button>
                    @endif
                </div>

                @if ($sprint->items->isEmpty())
                    <div class="p-6 text-center empty-state">
                        <p class="text-sm text-muted">No items in this sprint. @if ($sprint->isPlanned())Add backlog items@elseCompleted sprints are read-only.@endif</p>
                    </div>
                @else
                    <table class="data-table w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-border bg-soft">
                                <th class="px-3">Key</th>
                                <th class="px-3">Title</th>
                                <th class="px-3">Type</th>
                                <th class="px-3">Status</th>
                                <th class="px-3 text-right">Points</th>
                                <th class="px-3">Assignee</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @foreach ($sprint->items as $item)
                                <tr>
                                    <td class="px-3 py-3 font-mono font-semibold text-muted">{{ $item->key }}</td>
                                    <td class="px-3 py-3 text-text">{{ $item->title }}</td>
                                    <td class="px-3 py-3">{{ $item->type->label() }}</td>
                                    <td class="px-3 py-3">{{ $item->status->label() }}</td>
                                    <td class="px-3 py-3 text-right">{{ $item->story_points ?? '<span class="muted text-muted">—</span>' }}</td>
                                    <td class="px-3 py-3">{{ $item->assignee ? $item->assignee->name : '<span class="muted text-muted">—</span>' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="lg:col-span-4">
            <div class="card rounded-xl border border-border bg-card p-6 shadow-sm">
                <h2 class="mb-3 text-base font-bold text-text">Details</h2>
                <dl class="space-y-3 text-sm text-muted">
                    <div class="flex justify-between">
                        <dt class="font-semibold text-muted">Goal</dt>
                        <dd class="text-text">{{ $sprint->goal ?? '<span class="muted text-muted">—</span>' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-muted">Dates</dt>
                        <dd class="text-text">{{ $sprint->start_date }} → {{ $sprint->end_date }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-muted">Capacity</dt>
                        <dd class="text-text">{{ $sprint->capacity_points ?? '<span class="muted text-muted">Not set</span>' }}</dd>
                    </div>
                    @if ($sprint->capacity_note)
                        <div class="flex justify-between">
                            <dt class="font-semibold text-muted">Capacity note</dt>
                            <dd class="text-text">{{ $sprint->capacity_note }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if ($sprint->isPlanned())
                <div id="add-items" class="card rounded-xl border border-border bg-card p-6 shadow-sm mt-6">
                    <h2 class="mb-3 text-base font-bold text-text">Add backlog items</h2>
                    <p class="muted text-sm text-muted mb-4">Select items from this project's backlog to add to the sprint.</p>
                    <form method="POST" action="{{ route('projects.sprints.items', [$project, $sprint]) }}" class="space-y-3">
                        @csrf
                        <select name="items[]" multiple required class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary" size="6">
                            @foreach ($project->backlogItems()->inStatus(ItemStatus::Todo->value)->get() as $item)
                                <option value="{{ $item->id }}">{{ $item->key }} — {{ $item->title }}</option>
                            @endforeach
                        </select>
                        <div class="actions flex flex-wrap items-center gap-3 pt-1">
                            <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                                Add to sprint
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    @if ($sprint->isActive())
        <div class="card rounded-xl border border-border bg-card p-6 shadow-sm mt-6">
            <h2 class="mb-3 text-base font-bold text-text">Complete sprint</h2>
            <p class="muted text-sm text-muted mb-4">For each unfinished item, choose whether it goes to the next sprint or back to the backlog.</p>
            <form method="POST" action="{{ route('projects.sprints.complete', [$project, $sprint]) }}" class="space-y-3">
                @csrf
                @foreach ($sprint->items->whereNotIn('status', [ItemStatus::Done->value]) as $item)
                    <div class="flex items-start gap-3 p-3 rounded-lg border border-border bg-soft">
                        <span class="font-mono text-xs font-bold text-muted mt-0.5">{{ $item->key }}</span>
                        <div class="flex-grow">
                            <p class="text-sm font-medium text-text">{{ $item->title }}</p>
                            <p class="muted text-xs text-muted">{{ $item->status->label() }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-medium text-muted">Next sprint</label>
                            <input type="radio" name="dispositions[{{ $item->id }}]" value="next_sprint" class="text-primary">
                            <label class="text-sm font-medium text-muted ml-3">Backlog</label>
                            <input type="radio" name="dispositions[{{ $item->id }}]" value="backlog" class="text-primary">
                        </div>
                    </div>
                @endforeach
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                    Complete sprint
                </button>
            </form>
        </div>
    @endif
@endsection
