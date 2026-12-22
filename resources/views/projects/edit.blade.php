@extends('layouts.app')

@section('title', "Edit {$project->key} — SprintLab")

@section('content')
    <div class="page-header mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="page-title text-2xl font-bold text-slate-900">Edit {{ $project->key }} — {{ $project->name }}</h1>
            <p class="muted mt-1 text-sm text-slate-500">
                Project key <span class="mono font-mono font-semibold text-slate-700">{{ $project->key }}</span> is locked so future item keys stay consistent.
            </p>
        </div>
        <a href="{{ route('projects.show', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Back to project
        </a>
    </div>

    <div class="card rounded-xl border border-slate-200 bg-white p-7 shadow-sm">
        @if ($errors->any())
            <div class="alert-error mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('projects.update', $project) }}" id="project-edit-form" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">Project key</label>
                    <input
                        type="text"
                        value="{{ $project->key }}"
                        disabled
                        class="mono w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 font-mono text-sm font-semibold text-slate-600"
                    >
                </div>

                <div class="field">
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-700">Project name</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $project->name) }}"
                        maxlength="120"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                </div>
            </div>

            <div class="field">
                <label for="objective" class="mb-1.5 block text-sm font-medium text-slate-700">Objective</label>
                <textarea
                    id="objective"
                    name="objective"
                    rows="3"
                    maxlength="2000"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >{{ old('objective', $project->objective) }}</textarea>
            </div>

            <div class="grid-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="team_size" class="mb-1.5 block text-sm font-medium text-slate-700">Team size</label>
                    <input
                        id="team_size"
                        name="team_size"
                        type="number"
                        min="1"
                        max="500"
                        value="{{ old('team_size', $project->team_size) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                </div>

                <div class="field">
                    <label for="duration_weeks" class="mb-1.5 block text-sm font-medium text-slate-700">Duration (weeks)</label>
                    <input
                        id="duration_weeks"
                        name="duration_weeks"
                        type="number"
                        min="1"
                        max="260"
                        value="{{ old('duration_weeks', $project->duration_weeks) }}"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                </div>
            </div>

            <div class="grid-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="has_external_customer" class="mb-1.5 block text-sm font-medium text-slate-700">External customer?</label>
                    <select
                        id="has_external_customer"
                        name="has_external_customer"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="0" @selected(old('has_external_customer', $project->has_external_customer ? '1' : '0') === '0')>No</option>
                        <option value="1" @selected(old('has_external_customer', $project->has_external_customer ? '1' : '0') === '1')>Yes</option>
                    </select>
                </div>

                <div class="field">
                    <label for="has_contract" class="mb-1.5 block text-sm font-medium text-slate-700">Contract?</label>
                    <select
                        id="has_contract"
                        name="has_contract"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="0" @selected(old('has_contract', $project->has_contract ? '1' : '0') === '0')>No</option>
                        <option value="1" @selected(old('has_contract', $project->has_contract ? '1' : '0') === '1')>Yes</option>
                    </select>
                </div>
            </div>

            <div class="grid-2 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="criticality" class="mb-1.5 block text-sm font-medium text-slate-700">Criticality</label>
                    <select
                        id="criticality"
                        name="criticality"
                        required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        @foreach ($criticalities as $criticality)
                            <option
                                value="{{ $criticality->value }}"
                                @selected(old('criticality', $project->criticality->value) === $criticality->value)
                            >
                                {{ $criticality->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="profile" class="mb-1.5 block text-sm font-medium text-slate-700">Profile (leave blank to keep current)</label>
                    <select
                        id="profile"
                        name="profile"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                        <option value="" @selected(old('profile', '') === '')>Keep current ({{ $project->profile->label() }})</option>
                        @foreach ($profiles as $profile)
                            <option value="{{ $profile->value }}" @selected(old('profile') === $profile->value)>
                                {{ $profile->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="callout rounded-lg border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950" id="profile-suggestion-preview" aria-live="polite">
                <strong>Suggested profile: <span id="suggested-label">{{ $project->suggested_profile->label() }}</span></strong>
                <div id="suggested-reason" class="mt-1 text-xs text-indigo-900">
                    {{ $suggestionReason }}
                </div>
            </div>

            <div class="actions flex flex-wrap items-center gap-3 pt-1">
                <button type="submit" class="btn btn-primary-inline inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Save changes
                </button>
                <a href="{{ route('projects.show', $project) }}" class="btn btn-outline inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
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
        })();
    </script>
@endsection
