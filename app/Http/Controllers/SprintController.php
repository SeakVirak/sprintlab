<?php

namespace App\Http\Controllers;

use App\Http\Requests\Sprints\AddSprintItemsRequest;
use App\Http\Requests\Sprints\CompleteSprintRequest;
use App\Http\Requests\Sprints\StartSprintRequest;
use App\Http\Requests\Sprints\StoreSprintRequest;
use App\Models\Project;
use App\Models\Sprint;
use App\Services\SprintService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SprintController extends Controller
{
    public function index(Project $project): View
    {
        Gate::authorize('viewSprints', $project);

        $sprints = $project->sprints()->latest()->get();

        return view('sprints.index', compact('project', 'sprints'));
    }

    public function create(Project $project): View
    {
        $this->authorizeSprintAccess($project);

        return view('sprints.create', compact('project'));
    }

    public function store(StoreSprintRequest $request, Project $project, SprintService $service): RedirectResponse
    {
        $sprint = $service->createSprint($project, $request->validated(), $request->user());

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', 'Sprint created as Planned.');
    }

    public function show(Project $project, Sprint $sprint): View
    {
        Gate::authorize('viewSprints', $project);

        if ($sprint->project_id !== $project->id) {
            abort(404);
        }

        $sprint->load('items.creator', 'items.assignee');

        return view('sprints.show', compact('project', 'sprint'));
    }

    public function startChecklist(Project $project, Sprint $sprint): View
    {
        $this->authorizeSprintAccess($project);

        if ($sprint->project_id !== $project->id) {
            abort(404);
        }

        $sprint->load('items.assignee');

        $itemPoints = $sprint->items->sum(fn ($item) => $item->story_points ?? 0);
        $unassignedCount = $sprint->items->whereNull('assignee_id')->count();
        $goalSet = ! empty($sprint->goal);

        return view('sprints.start', compact('project', 'sprint', 'itemPoints', 'unassignedCount', 'goalSet'));
    }

    public function start(StartSprintRequest $request, Project $project, Sprint $sprint, SprintService $service): RedirectResponse
    {
        $this->authorizeSprintAccess($project);

        if ($sprint->project_id !== $project->id) {
            abort(404);
        }

        $validated = $request->validated();

        $service->startSprint(
            $sprint,
            (int) $validated['capacity_points'],
            $validated['capacity_note'] ?? null
        );

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', 'Sprint started.');
    }

    public function complete(CompleteSprintRequest $request, Project $project, Sprint $sprint, SprintService $service): RedirectResponse
    {
        $this->authorizeSprintAccess($project);

        if ($sprint->project_id !== $project->id) {
            abort(404);
        }

        $dispositions = $request->validated('dispositions');

        $service->completeSprint($sprint, $dispositions);

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', 'Sprint completed.');
    }

    public function destroy(Project $project, Sprint $sprint, SprintService $service): RedirectResponse
    {
        $this->authorizeSprintAccess($project);

        if ($sprint->project_id !== $project->id) {
            abort(404);
        }

        $service->deletePlannedSprint($sprint);

        return redirect()
            ->route('projects.sprints', $project)
            ->with('status', 'Sprint deleted; items returned to the backlog.');
    }

    public function addItems(AddSprintItemsRequest $request, Project $project, Sprint $sprint, SprintService $service): RedirectResponse
    {
        $this->authorizeSprintAccess($project);

        if ($sprint->project_id !== $project->id) {
            abort(404);
        }

        $service->addItems($sprint, $request->validated('items'), $request->user());

        return redirect()
            ->route('projects.sprints.show', [$project, $sprint])
            ->with('status', 'Items added to sprint.');
    }

    private function authorizeSprintAccess(Project $project): void
    {
        if ($project->profile->value === 'lite') {
            abort(403);
        }

        Gate::authorize('update', $project);
    }
}
