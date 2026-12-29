@extends('layouts.app')

@section('title', "Report a bug — {{ $project->key }} — SprintLab")

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <span class="badge-pill rounded-full bg-soft px-2.5 py-0.5 font-mono text-xs font-semibold text-muted">
                {{ $project->key }}
            </span>
            <h1 class="page-title">Report a bug</h1>
            <p class="muted mt-1 text-sm text-muted">
                Bug reports are routed by severity: S1 goes to the active sprint; S2 is flagged to PM and PO;
                S3/S4 go to the top of the backlog labeled "Needs triage".
            </p>
        </div>
        <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
            Back to overview
        </a>
    </div>

    <div class="card rounded-xl border border-border bg-card p-6 shadow-sm">
        <form method="POST" action="{{ route('projects.bug_reports.store', $project) }}" class="space-y-5">
            @csrf

            <div class="field">
                <label for="title" class="mb-1.5 block text-sm font-medium text-muted">Title</label>
                <input
                    id="title"
                    name="title"
                    type="text"
                    value="{{ old('title') }}"
                    placeholder="e.g. Login fails on staging after password reset"
                    maxlength="255"
                    required
                    class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                >
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="severity" class="mb-1.5 block text-sm font-medium text-muted">Severity</label>
                    <select
                        id="severity"
                        name="severity"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                        <option value="s1" {{ old('severity', 's1') === 's1' ? 'selected' : '' }}>S1 – Critical</option>
                        <option value="s2" {{ old('severity', 's1') === 's2' ? 'selected' : '' }}>S2 – High</option>
                        <option value="s3" {{ old('severity', 's1') === 's3' ? 'selected' : '' }}>S3 – Medium</option>
                        <option value="s4" {{ old('severity', 's1') === 's4' ? 'selected' : '' }}>S4 – Low</option>
                    </select>
                </div>

                <div class="field">
                    <label for="where_found" class="mb-1.5 block text-sm font-medium text-muted">Where found</label>
                    <select
                        id="where_found"
                        name="where_found"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                        <option value="staging" {{ old('where_found', 'staging') === 'staging' ? 'selected' : '' }}>Staging</option>
                        <option value="user_testing" {{ old('where_found', 'staging') === 'user_testing' ? 'selected' : '' }}>User testing</option>
                        <option value="production" {{ old('where_found', 'staging') === 'production' ? 'selected' : '' }}>Production</option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="related_item_id" class="mb-1.5 block text-sm font-medium text-muted">Related backlog item (optional)</label>
                <select
                    id="related_item_id"
                    name="related_item_id"
                    class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                >
                    <option value="">None</option>
                    @foreach ($relatedItems as $item)
                        <option value="{{ $item->id }}">{{ $item->key }} — {{ $item->title }}</option>
                    @endforeach
                </select>
                <p class="muted mt-1 text-xs text-muted">For S1, the related item's developer is notified alongside PM and PO.</p>
            </div>

            <div class="field">
                <label for="steps" class="mb-1.5 block text-sm font-medium text-muted">Steps to reproduce</label>
                <textarea
                    id="steps"
                    name="steps"
                    rows="4"
                    required
                    class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                >{{ old('steps') }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="expected_result" class="mb-1.5 block text-sm font-medium text-muted">Expected result</label>
                    <textarea
                        id="expected_result"
                        name="expected_result"
                        rows="3"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >{{ old('expected_result') }}</textarea>
                </div>

                <div class="field">
                    <label for="actual_result" class="mb-1.5 block text-sm font-medium text-muted">Actual result</label>
                    <textarea
                        id="actual_result"
                        name="actual_result"
                        rows="3"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >{{ old('actual_result') }}</textarea>
                </div>
            </div>

            <div class="callout rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950">
                <strong>Who will be notified:</strong>
                <span id="notify-preview" class="ml-2">{{ $notifiedBySeverity[old('severity', 's1')] }}</span>
            </div>

            <div class="actions flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                    File bug report
                </button>
                <a href="{{ route('projects.show', $project) }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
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
