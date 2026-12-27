@extends('layouts.app')

@section('title', "Bug #{{ $bug->id }} — {{ $project->key }} — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                {{ $project->key }}
            </span>
            <span class="badge inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold @php echo match ($bug->severity) { App\Enums\BugSeverity::S1 => 'badge-red bg-red-100 text-red-800', App\Enums\BugSeverity::S2 => 'badge-amber bg-amber-100 text-amber-800', App\Enums\BugSeverity::S3 => 'badge-slate bg-slate-100 text-slate-800', App\Enums\BugSeverity::S4 => 'badge-slate bg-slate-200 text-slate-700' }; @endphp">
                {{ $bug->severity->label() }}
            </span>
            <h1 class="page-title text-2xl font-bold text-slate-900">Bug #{{ $bug->id }}</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.show', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Back to overview
            </a>
            @can('create', [App\Models\BugReport::class, $project])
                <a href="{{ route('projects.bug_reports.create', $project) }}" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Report another bug
                </a>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <div class="alert-success mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm mb-6">
                <h2 class="mb-3 text-base font-bold text-slate-900">Bug report</h2>
                <dl class="space-y-4 text-sm text-slate-700">
                    <div class="flex justify-between">
                        <dt class="font-semibold text-slate-600">Title</dt>
                        <dd class="text-slate-900">{{ $bug->title }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-slate-600">Severity</dt>
                        <dd class="text-slate-900">{{ $bug->severity->label() }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-slate-600">Where found</dt>
                        <dd class="text-slate-900">{{ $bug->where_found->label() }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-600">Steps to reproduce</dt>
                        <dd class="mt-0.5 text-slate-900 whitespace-pre-wrap">{{ $bug->steps }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-600">Expected result</dt>
                        <dd class="mt-0.5 text-slate-900 whitespace-pre-wrap">{{ $bug->expected_result }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-slate-600">Actual result</dt>
                        <dd class="mt-0.5 text-slate-900 whitespace-pre-wrap">{{ $bug->actual_result }}</dd>
                    </div>
                    @if ($bug->relatedItem)
                        <div class="flex justify-between">
                            <dt class="font-semibold text-slate-600">Related item</dt>
                            <dd class="text-slate-900 font-mono">{{ $bug->relatedItem->key }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="font-semibold text-slate-600">Reported by</dt>
                        <dd class="text-slate-900">{{ $bug->reporter ? $bug->reporter->name : '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-slate-600">Project</dt>
                        <dd class="text-slate-900">{{ $bug->project->name }} ({{ $bug->project->key }})</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="lg:col-span-4">
            <div class="card rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-3 text-base font-bold text-slate-900">Routing</h2>
                <p class="mb-4 text-sm text-slate-600">
                    @switch($bug->severity->value)
                        @case('s1')
                            Added to the active sprint. PM, Product Owner, and the related item’s developer were notified.
                        @break
                        @case('s2')
                            Flagged for PM and Product Owner: plan within 1 working day.
                        @break
                        @default
                            Placed at the top of the backlog, labeled "Needs triage". No one is notified.
                    @endswitch
                </p>
            </div>
        </div>
    </div>
@endsection
