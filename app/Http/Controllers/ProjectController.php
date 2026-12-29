<?php

namespace App\Http\Controllers;

use App\Enums\ProjectCriticality;
use App\Enums\ProjectProfile;
use App\Enums\ProjectStatus;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectProfileRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectProfileSuggester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        if ($request->boolean('select_project')) {
            session()->flash('status', 'Select a project first.');
        }

        $projects = Project::query()
            ->visibleTo($request->user())
            ->with('creator')
            ->withCount('members')
            ->latest()
            ->get();

        return view('projects.index', compact('projects'));
    }

    public function create(): View
    {
        Gate::authorize('create', Project::class);

        return view('projects.create', [
            'criticalities' => ProjectCriticality::cases(),
            'profiles' => ProjectProfile::cases(),
        ]);
    }

    public function store(StoreProjectRequest $request, ProjectProfileSuggester $suggester): RedirectResponse
    {
        $validated = $request->validated();
        $criticality = ProjectCriticality::from($validated['criticality']);

        $suggestedProfile = $suggester->suggest(
            (int) $validated['team_size'],
            (int) $validated['duration_weeks'],
            (bool) $validated['has_external_customer'],
            (bool) $validated['has_contract'],
            $criticality,
        );

        $chosenProfile = isset($validated['profile'])
            ? ProjectProfile::from($validated['profile'])
            : $suggestedProfile;

        $project = DB::transaction(function () use ($request, $validated, $criticality, $suggestedProfile, $chosenProfile) {
            $project = new Project([
                'key' => $validated['key'],
                'name' => $validated['name'],
                'objective' => $validated['objective'],
                'team_size' => (int) $validated['team_size'],
                'duration_weeks' => (int) $validated['duration_weeks'],
                'has_external_customer' => (bool) $validated['has_external_customer'],
                'has_contract' => (bool) $validated['has_contract'],
                'criticality' => $criticality,
                'profile' => $chosenProfile,
            ]);

            $project->forceFill([
                'suggested_profile' => $suggestedProfile,
                'status' => ProjectStatus::Draft,
                'created_by' => $request->user()->id,
            ])->save();

            $project->members()->attach($request->user()->id);

            return $project;
        });

        return redirect()
            ->route('projects.show', $project)
            ->with('status', "Project {$project->key} created as Draft.");
    }

    public function show(Project $project, ProjectProfileSuggester $suggester): View
    {
        Gate::authorize('view', $project);

        $project->load([
            'creator',
            'members' => fn ($query) => $query->orderBy('name'),
        ]);

        $suggestionReason = $suggester->reason(
            $project->team_size,
            $project->duration_weeks,
            $project->has_external_customer,
            $project->has_contract,
            $project->criticality,
        );

        $availableUsers = Gate::allows('manageMembers', $project)
            ? User::query()
                ->whereNotIn('id', $project->members->pluck('id'))
                ->orderBy('name')
                ->get()
            : collect();

        return view('projects.show', [
            'project' => $project,
            'profiles' => ProjectProfile::cases(),
            'suggestionReason' => $suggestionReason,
            'availableUsers' => $availableUsers,
        ]);
    }

    public function edit(Project $project, ProjectProfileSuggester $suggester): View
    {
        Gate::authorize('update', $project);

        $suggestionReason = $suggester->reason(
            $project->team_size,
            $project->duration_weeks,
            $project->has_external_customer,
            $project->has_contract,
            $project->criticality,
        );

        return view('projects.edit', [
            'project' => $project,
            'criticalities' => ProjectCriticality::cases(),
            'profiles' => ProjectProfile::cases(),
            'suggestionReason' => $suggestionReason,
        ]);
    }

    public function update(UpdateProjectRequest $request, Project $project, ProjectProfileSuggester $suggester): RedirectResponse
    {
        $validated = $request->validated();
        $criticality = ProjectCriticality::from($validated['criticality']);

        $suggestedProfile = $suggester->suggest(
            (int) $validated['team_size'],
            (int) $validated['duration_weeks'],
            (bool) $validated['has_external_customer'],
            (bool) $validated['has_contract'],
            $criticality,
        );

        $project->fill([
            'name' => $validated['name'],
            'objective' => $validated['objective'],
            'team_size' => (int) $validated['team_size'],
            'duration_weeks' => (int) $validated['duration_weeks'],
            'has_external_customer' => (bool) $validated['has_external_customer'],
            'has_contract' => (bool) $validated['has_contract'],
            'criticality' => $criticality,
            'profile' => isset($validated['profile'])
                ? ProjectProfile::from($validated['profile'])
                : $project->profile,
        ]);

        $project->forceFill([
            'suggested_profile' => $suggestedProfile,
        ])->save();

        return redirect()
            ->route('projects.show', $project)
            ->with('status', "Project {$project->key} updated.");
    }

    public function activate(Project $project): RedirectResponse
    {
        Gate::authorize('activate', $project);

        if ($project->isDraft()) {
            $project->forceFill(['status' => ProjectStatus::Active])->save();

            return redirect()
                ->route('projects.show', $project)
                ->with('status', "Project {$project->key} is now Active.");
        }

        return redirect()
            ->route('projects.show', $project)
            ->with('status', "Project {$project->key} is already Active.");
    }

    public function updateProfile(UpdateProjectProfileRequest $request, Project $project): RedirectResponse
    {
        $profile = ProjectProfile::from($request->validated('profile'));
        $project->update(['profile' => $profile]);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', "Project profile updated to {$profile->label()}.");
    }

    public function sprints(Project $project): View
    {
        Gate::authorize('viewSprints', $project);

        return view('projects.sprints', compact('project'));
    }
}
