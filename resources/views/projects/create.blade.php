@extends('layouts.app')

@section('title', 'New project — SprintLab')

@section('content')
    <div class="page-header mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="page-title">New project</h1>
            <p class="muted mt-1 text-sm text-muted">
                New projects start as <strong class="font-semibold text-muted">Draft</strong>. SprintLab suggests a profile based on your inputs.
            </p>
        </div>
        <a href="{{ route('projects.index') }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
            Back to projects
        </a>
    </div>

    <div class="card rounded-xl border border-border bg-card p-6 shadow-sm">
        <form method="POST" action="{{ route('projects.store') }}" id="project-form" class="space-y-4">
            @csrf

            <div class="grid-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="key" class="mb-1.5 block text-sm font-medium text-muted">Project key</label>
                    <input
                        id="key"
                        name="key"
                        type="text"
                        value="{{ old('key') }}"
                        placeholder="TMP"
                        maxlength="10"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm uppercase focus:border-primary"
                    >
                    <div class="muted mt-1 text-xs text-muted">2–10 uppercase letters or digits, starting with a letter.</div>
                </div>

                <div class="field">
                    <label for="name" class="mb-1.5 block text-sm font-medium text-muted">Project name</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name') }}"
                        placeholder="Campus Portal"
                        maxlength="120"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                </div>
            </div>

            <div class="field">
                <label for="objective" class="mb-1.5 block text-sm font-medium text-muted">Objective</label>
                <textarea
                    id="objective"
                    name="objective"
                    rows="3"
                    maxlength="2000"
                    required
                    class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                >{{ old('objective') }}</textarea>
            </div>

            <div class="grid-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="team_size" class="mb-1.5 block text-sm font-medium text-muted">Team size</label>
                    <input
                        id="team_size"
                        name="team_size"
                        type="number"
                        min="1"
                        max="500"
                        value="{{ old('team_size', 4) }}"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                </div>

                <div class="field">
                    <label for="duration_weeks" class="mb-1.5 block text-sm font-medium text-muted">Duration (weeks)</label>
                    <input
                        id="duration_weeks"
                        name="duration_weeks"
                        type="number"
                        min="1"
                        max="260"
                        value="{{ old('duration_weeks', 8) }}"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                </div>
            </div>

            <div class="grid-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="has_external_customer" class="mb-1.5 block text-sm font-medium text-muted">External customer?</label>
                    <select
                        id="has_external_customer"
                        name="has_external_customer"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                        <option value="0" @selected(old('has_external_customer', '0') === '0')>No</option>
                        <option value="1" @selected(old('has_external_customer') === '1')>Yes</option>
                    </select>
                </div>

                <div class="field">
                    <label for="has_contract" class="mb-1.5 block text-sm font-medium text-muted">Contract?</label>
                    <select
                        id="has_contract"
                        name="has_contract"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                        <option value="0" @selected(old('has_contract', '0') === '0')>No</option>
                        <option value="1" @selected(old('has_contract') === '1')>Yes</option>
                    </select>
                </div>
            </div>

            <div class="grid-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="criticality" class="mb-1.5 block text-sm font-medium text-muted">Criticality</label>
                    <select
                        id="criticality"
                        name="criticality"
                        required
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                        @foreach ($criticalities as $criticality)
                            <option
                                value="{{ $criticality->value }}"
                                @selected(old('criticality', App\Enums\ProjectCriticality::Medium->value) === $criticality->value)
                            >
                                {{ $criticality->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="profile" class="mb-1.5 block text-sm font-medium text-muted">Profile (accept suggestion or override)</label>
                    <select
                        id="profile"
                        name="profile"
                        class="w-full rounded-lg border border-border bg-input px-3 py-2 text-sm focus:border-primary"
                    >
                        <option value="" @selected(old('profile', '') === '')>Use suggested profile</option>
                        @foreach ($profiles as $profile)
                            <option value="{{ $profile->value }}" @selected(old('profile') === $profile->value)>
                                {{ $profile->label() }} — {{ $profile->description() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="callout rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950" id="profile-suggestion-preview" aria-live="polite">
                <strong>Suggested profile: <span id="suggested-label">Standard</span></strong>
                <div id="suggested-reason" class="mt-1 text-xs text-indigo-900">
                    Preview updates automatically. The server verifies and saves the official suggestion on submit.
                </div>
            </div>

            <div class="actions flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-hover">
                    Create project (Draft)
                </button>
                <a href="{{ route('projects.index') }}" class="rounded-lg border border-border bg-input px-4 py-2 text-sm font-semibold text-muted shadow-sm hover:bg-soft">
                    Cancel
                </a>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const teamInput = document.getElementById('team_size');
            const durationInput = document.getElementById('duration_weeks');
            const externalSelect = document.getElementById('has_external_customer');
            const contractSelect = document.getElementById('has_contract');
            const criticalitySelect = document.getElementById('criticality');
            const labelEl = document.getElementById('suggested-label');
            const reasonEl = document.getElementById('suggested-reason');

            function updateSuggestion() {
                const teamSize = parseInt(teamInput.value, 10) || 0;
                const durationWeeks = parseInt(durationInput.value, 10) || 0;
                const hasExternal = externalSelect.value === '1';
                const hasContract = contractSelect.value === '1';
                const criticality = criticalitySelect.value;

                const formalTriggers = [];
                if (hasExternal) formalTriggers.push('external customer');
                if (hasContract) formalTriggers.push('contract');
                if (criticality === 'high') formalTriggers.push('high criticality');

                if (formalTriggers.length > 0) {
                    labelEl.textContent = 'Formal';
                    reasonEl.textContent = 'Suggested Formal because of: ' + formalTriggers.join(', ') + '.';
                } else if (teamSize > 0 && durationWeeks > 0 && teamSize <= 3 && durationWeeks <= 6) {
                    labelEl.textContent = 'Lite';
                    reasonEl.textContent = 'Suggested Lite because team size is 3 or fewer and duration is 6 weeks or fewer (Sprints page hidden).';
                } else {
                    labelEl.textContent = 'Standard';
                    reasonEl.textContent = 'Suggested Standard because team size or duration exceeds Lite limits without Formal triggers.';
                }
            }

            [teamInput, durationInput, externalSelect, contractSelect, criticalitySelect].forEach(function (el) {
                el.addEventListener('input', updateSuggestion);
                el.addEventListener('change', updateSuggestion);
            });

            updateSuggestion();
        })();
    </script>
@endsection
