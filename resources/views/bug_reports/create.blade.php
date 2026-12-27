@extends('layouts.app')

@section('title', "Report a bug — {{ $project->key }} — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge badge-slate mono inline-block rounded-full bg-slate-200 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                {{ $project->key }}
            </span>
            <h1 class="page-title text-2xl font-bold text-slate-900">Report a bug</h1>
            <p class="muted mt-1 text-sm text-slate-500">
                Bug reports are routed by severity: S1 goes to the active sprint; S2 is flagged to PM and PO;
                S3/S4 go to the top of the backlog labeled "Needs triage".
            </p>
        </div>
        <a href="{{ route('projects.show', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Back to overview
        </a>
    </div>

    @if ($errors->any())
        <div class="alert-error mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="card rounded-xl border border-slate-200 bg-white p-7 shadow-sm">
        <form method="POST" action="{{ route('projects.bug_reports.store', $project) }}" class="space-y-5">
            @csrf

            <div class="field">
                <label for="title" class="mb-1.5 block text-sm font-medium text-slate-700">Title</label>
                <input
                    id="title"
                    name="title"
                    type="text"
                    value="{{ old('title') }}"
                    placeholder="e.g. Login fails on staging after password reset"
                    maxlength="255"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="severity" class="mb-1.5 block text-sm font-medium text-slate-700">Severity</label>
                    <select
                        id="severity"
                        name="severity"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="s1" {{ old('severity', 's1') === 's1' ? 'selected' : '' }}>S1 – Critical</option>
                        <option value="s2" {{ old('severity', 's1') === 's2' ? 'selected' : '' }}>S2 – High</option>
                        <option value="s3" {{ old('severity', 's1') === 's3' ? 'selected' : '' }}>S3 – Medium</option>
                        <option value="s4" {{ old('severity', 's1') === 's4' ? 'selected' : '' }}>S4 – Low</option>
                    </select>
                </div>

                <div class="field">
                    <label for="where_found" class="mb-1.5 block text-sm font-medium text-slate-700">Where found</label>
                    <select
                        id="where_found"
                        name="where_found"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="staging" {{ old('where_found', 'staging') === 'staging' ? 'selected' : '' }}>Staging</option>
                        <option value="user_testing" {{ old('where_found', 'staging') === 'user_testing' ? 'selected' : '' }}>User testing</option>
                        <option value="production" {{ old('where_found', 'staging') === 'production' ? 'selected' : '' }}>Production</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="related_item_id" class="mb-1.5 block text-sm font-medium text-slate-700">Related backlog item (optional)</label>
                <select
                    id="related_item_id"
                    name="related_item_id"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                    <option value="">None</option>
                    @foreach ($relatedItems as $item)
                        <option value="{{ $item->id }}">{{ $item->key }} — {{ $item->title }}</option>
                    @endforeach
                </select>
                <p class="muted mt-1 text-xs text-slate-500">For S1, the related item’s developer is notified alongside PM and PO.</p>
            </div>

            <div class="field">
                <label for="steps" class="mb-1.5 block text-sm font-medium text-slate-700">Steps to reproduce</label>
                <textarea
                    id="steps"
                    name="steps"
                    rows="4"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >{{ old('steps') }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="expected_result" class="mb-1.5 block text-sm font-medium text-slate-700">Expected result</label>
                    <textarea
                        id="expected_result"
                        name="expected_result"
                        rows="3"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >{{ old('expected_result') }}</textarea>
                </div>

                <div class="field">
                    <label for="actual_result" class="mb-1.5 block text-sm font-medium text-slate-700">Actual result</label>
                    <textarea
                        id="actual_result"
                        name="actual_result"
                        rows="3"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >{{ old('actual_result') }}</textarea>
                </div>
            </div>

            <div class="callout rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950">
                <strong>Who will be notified:</strong>
                <span id="notify-preview" class="ml-2">{{ $notifiedBySeverity[old('severity', 's1')] }}</span>
            </div>

            <div class="actions flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    File bug report
                </button>
                <a href="{{ route('projects.show', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const severitySelect = document.getElementById('severity');
            const previewEl = document.getElementById('notify-preview');
            const notifiedBySeverity = @json($notifiedBySeverity);

            function updatePreview() {
                previewEl.textContent = notifiedBySeverity[severitySelect.value] ?? notifiedBySeverity.s1;
            }

            severitySelect.addEventListener('change', updatePreview);
        })();
    </script>
@endsection
