@extends('layouts.app')

@php
use App\Enums\ItemStatus;
use App\Enums\SprintStatus;
@endphp

@section('title', "{{ $sprint->name }} — {{ $project->key }} — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                {{ $project->key }}
            </span>
            <span class="badge inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold @php echo match ($sprint->status) { SprintStatus::Planned => 'badge-slate bg-slate-100 text-slate-800', SprintStatus::Active => 'badge-blue bg-blue-100 text-blue-800', SprintStatus::Completed => 'badge-green bg-green-100 text-green-800' }; @endphp">
                {{ $sprint->status->label() }}
            </span>
            <h1 class="page-title text-2xl font-bold text-slate-900">{{ $sprint->name }}</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.sprints', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to sprints
            </a>
            @can('update', $project)
                @if ($project->profile->value !== 'lite' && $sprint->isPlanned())
                    <form method="POST" action="{{ route('projects.sprints.start', [$project, $sprint]) }}" class="inline-block" onsubmit="return confirm('Start this sprint? You will set capacity and review the checklist.');">
                        @csrf
                        <button type="submit" class="btn btn-success inline-flex items-center justify-center rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                            Start sprint
                        </button>
                    </form>
                @elseif ($project->profile->value !== 'lite' && $sprint->isActive())
                    <form method="POST" action="{{ route('projects.sprints.complete', [$project, $sprint]) }}" class="inline-block" onsubmit="return confirm('Complete this sprint? Choose next sprint or backlog for each unfinished item.');">
                        @csrf
                        <button type="submit" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Complete sprint
                        </button>
                    </form>
                @endif
            @endcan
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-base font-bold text-slate-900">Sprint items ({{ $sprint->items->count() }})</h2>
                    @if ($sprint->isPlanned())
                        <button type="button" class="btn btn-primary-inline text-xs" onclick="document.getElementById('add-items').scrollIntoView();">
                            Add items
                        </button>
                    @endif
                </div>

                @if ($sprint->items->isEmpty())
                    <div class="p-6 text-center">
                        <p class="muted text-sm text-slate-500">No items in this sprint. @if ($sprint->isPlanned())Add backlog items@elseCompleted sprints are read-only.@endif</p>
                    </div>
                @else
                    <table class="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                                <th class="px-3 py-3">Key</th>
                                <th class="px-3 py-3">Title</th>
                                <th class="px-3 py-3">Type</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3 text-right">Points</th>
                                <th class="px-3 py-3">Assignee</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($sprint->items as $item)
                                <tr>
                                    <td class="px-3 py-3 font-mono font-semibold text-slate-700">{{ $item->key }}</td>
                                    <td class="px-3 py-3 text-slate-900">{{ $item->title }}</td>
                                    <td class="px-3 py-3">{{ $item->type->label() }}</td>
                                    <td class="px-3 py-3">{{ $item->status->label() }}</td>
                                    <td class="px-3 py-3 text-right">{{ $item->story_points ?? '<span class="muted text-slate-400">—</span>' }}</td>
                                    <td class="px-3 py-3">{{ $item->assignee ? $item->assignee->name : '<span class="muted text-slate-400">—</span>' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="lg:col-span-4">
            <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-3 text-base font-bold text-slate-900">Details</h2>
                <dl class="space-y-3 text-sm text-slate-700">
                    <div class="flex justify-between">
                        <dt class="font-semibold text-slate-600">Goal</dt>
                        <dd class="text-slate-900">{{ $sprint->goal ?? '<span class="muted text-slate-400">—</span>' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-slate-600">Dates</dt>
                        <dd class="text-slate-900">{{ $sprint->start_date }} → {{ $sprint->end_date }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-slate-600">Capacity</dt>
                        <dd class="text-slate-900">{{ $sprint->capacity_points ?? '<span class="muted text-slate-400">Not set</span>' }}</dd>
                    </div>
                    @if ($sprint->capacity_note)
                        <div class="flex justify-between">
                            <dt class="font-semibold text-slate-600">Capacity note</dt>
                            <dd class="text-slate-900">{{ $sprint->capacity_note }}</dd>
                        </div>
                    @endif
                </dl>
            </div>

            @if ($sprint->isPlanned())
                <div id="add-items" class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm mt-6">
                    <h2 class="mb-3 text-base font-bold text-slate-900">Add backlog items</h2>
                    <p class="muted text-sm text-slate-600 mb-4">Select items from this project's backlog to add to the sprint.</p>
                    <form method="POST" action="{{ route('projects.sprints.items', [$project, $sprint]) }}" class="space-y-3">
                        @csrf
                        <select name="items[]" multiple required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500" size="6">
                            @foreach ($project->backlogItems()->inStatus(ItemStatus::Todo->value)->get() as $item)
                                <option value="{{ $item->id }}">{{ $item->key }} — {{ $item->title }}</option>
                            @endforeach
                        </select>
                        <div class="actions flex flex-wrap items-center gap-3 pt-1">
                            <button type="submit" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                                Add to sprint
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>

    @if ($sprint->isActive())
        <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm mt-6">
            <h2 class="mb-3 text-base font-bold text-slate-900">Complete sprint</h2>
            <p class="muted text-sm text-slate-600 mb-4">For each unfinished item, choose whether it goes to the next sprint or back to the backlog.</p>
            <form method="POST" action="{{ route('projects.sprints.complete', [$project, $sprint]) }}" class="space-y-3">
                @csrf
                @foreach ($sprint->items->whereNotIn('status', [ItemStatus::Done->value]) as $item)
                    <div class="flex items-start gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50">
                        <span class="font-mono text-xs font-bold text-slate-500 mt-0.5">{{ $item->key }}</span>
                        <div class="flex-grow">
                            <p class="text-sm font-medium text-slate-900">{{ $item->title }}</p>
                            <p class="muted text-xs text-slate-500">{{ $item->status->label() }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="text-sm font-medium text-slate-700">Next sprint</label>
                            <input type="radio" name="dispositions[{{ $item->id }}]" value="next_sprint" class="text-indigo-600 focus:ring-indigo-500">
                            <label class="text-sm font-medium text-slate-700 ml-3">Backlog</label>
                            <input type="radio" name="dispositions[{{ $item->id }}]" value="backlog" class="text-indigo-600 focus:ring-indigo-500">
                        </div>
                    </div>
                @endforeach
                <button type="submit" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Complete sprint
                </button>
            </form>
        </div>
    @endif
@endsection
