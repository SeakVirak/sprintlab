<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Http\Requests\BacklogItems\ReorderBacklogItemsRequest;
use App\Http\Requests\BacklogItems\StoreBacklogItemRequest;
use App\Http\Requests\BacklogItems\UpdateBacklogItemRequest;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Services\BacklogItemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BacklogController extends Controller
{
    public function index(Project $project): View
    {
        Gate::authorize('backlog.viewAny', $project);

        $items = BacklogItem::query()
            ->forProject($project)
            ->with(['creator', 'assignee', 'parent'])
            ->ordered()
            ->get();

        return view('backlog.index', compact('project', 'items'));
    }

    public function store(StoreBacklogItemRequest $request, Project $project, BacklogItemService $service): RedirectResponse
    {
        $validated = $request->validated();

        $suggested = $service->suggestKey($project);

        $item = BacklogItem::query()->create([
            'project_id' => $project->id,
            'key' => $suggested['key'],
            'type' => $validated['type'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'acceptance_criteria' => $validated['acceptance_criteria'] ?? null,
            'story_points' => $validated['story_points'] ?? null,
            'priority' => $validated['priority'],
            'status' => ItemStatus::Todo->value,
            'assignee_id' => $validated['assignee_id'] ?? null,
            'parent_id' => $validated['parent_id'] ?? null,
            'order' => $suggested['order'],
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('projects.backlog', $project)
            ->with('status', "Backlog item {$item->key} created.");
    }

    public function update(UpdateBacklogItemRequest $request, Project $project, BacklogItem $backlog_item): RedirectResponse
    {
        if ($backlog_item->project_id !== $project->id) {
            abort(404);
        }

        if ($backlog_item->inCompletedSprint()) {
            abort(403, 'Completed sprints are read-only.');
        }

        $validated = $request->validated();

        $backlog_item->update($validated);

        return redirect()
            ->route('projects.backlog', $backlog_item->project)
            ->with('status', "Backlog item {$backlog_item->key} updated.");
    }

    public function destroy(Project $project, BacklogItem $backlog_item): RedirectResponse
    {
        if ($backlog_item->project_id !== $project->id) {
            abort(404);
        }

        Gate::authorize('delete', $backlog_item);

        $key = $backlog_item->key;

        $backlog_item->delete();

        return redirect()
            ->route('projects.backlog', $project)
            ->with('status', "Backlog item {$key} deleted.");
    }

    public function reorder(
        ReorderBacklogItemsRequest $request,
        Project $project,
        BacklogItemService $service,
    ): JsonResponse {
        $orderedIds = $request->validatedProjectItemIds($project);

        $service->reorder($project, $orderedIds);

        return response()->json(['status' => 'order saved']);
    }
}
