@extends('layouts.app')

@section('title', "Bug #{{ $bug->id }} — {{ $project->key }} — SprintLab")

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge-pill rounded-full bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted">
                {{ $project->key }}
            </span>
            <span class="badge-pill inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold @php echo match ($bug->severity) { App\Enums\BugSeverity::S1 => 'bg-red-100 text-red-800', App\Enums\BugSeverity::S2 => 'bg-amber-100 text-amber-800', App\Enums\BugSeverity::S3 => 'bg-soft text-text', App\Enums\BugSeverity::S4 => 'bg-soft text-muted' }; @endphp">
                {{ $bug->severity->label() }}
            </span>
            <h1 class="page-title">Bug #{{ $bug->id }}</h1>
        </div>
        <div class="actions flex flex-wrap items-center gap-2">
            <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                Back to overview
            </a>
            @can('create', [App\Models\BugReport::class, $project])
                <a href="{{ route('projects.bug_reports.create', $project) }}" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                    Report another bug
                </a>
            @endcan
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <div class="card rounded-xl border border-border bg-card p-6 shadow-sm mb-6">
                <h2 class="mb-3 text-base font-bold text-text">Bug report</h2>
                <dl class="space-y-4 text-sm text-muted">
                    <div class="flex justify-between">
                        <dt class="font-semibold text-muted">Title</dt>
                        <dd class="text-text">{{ $bug->title }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-muted">Severity</dt>
                        <dd class="text-text">{{ $bug->severity->label() }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-muted">Where found</dt>
                        <dd class="text-text">{{ $bug->where_found->label() }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-muted">Steps to reproduce</dt>
                        <dd class="mt-0.5 text-text whitespace-pre-wrap">{{ $bug->steps }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-muted">Expected result</dt>
                        <dd class="mt-0.5 text-text whitespace-pre-wrap">{{ $bug->expected_result }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-muted">Actual result</dt>
                        <dd class="mt-0.5 text-text whitespace-pre-wrap">{{ $bug->actual_result }}</dd>
                    </div>
                    @if ($bug->relatedItem)
                        <div class="flex justify-between">
                            <dt class="font-semibold text-muted">Related item</dt>
                            <dd class="text-text font-mono">{{ $bug->relatedItem->key }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between">
                        <dt class="font-semibold text-muted">Reported by</dt>
                        <dd class="text-text">{{ $bug->reporter ? $bug->reporter->name : '—' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="font-semibold text-muted">Project</dt>
                        <dd class="text-text">{{ $bug->project->name }} ({{ $bug->project->key }})</dd>
                    </div>
                </dl>
            </div>
        </div>

        <div class="lg:col-span-4">
            <div class="card rounded-xl border border-border bg-card p-6 shadow-sm">
                <h2 class="mb-3 text-base font-bold text-text">Routing</h2>
                <p class="mb-4 text-sm text-muted">
                    @switch($bug->severity->value)
                        @case('s1')
                            Added to the active sprint. PM, Product Owner, and the related item's developer were notified.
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
