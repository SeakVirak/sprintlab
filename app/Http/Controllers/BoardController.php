<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Http\Requests\Board\BlockBacklogItemRequest;
use App\Http\Requests\Board\MoveBacklogItemRequest;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;
use App\Services\BoardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BoardController extends Controller
{
    public function index(Project $project): View
    {
        Gate::authorize('backlog.viewAny', $project);

        $items = BacklogItem::query()
            ->forProject($project)
            ->with(['creator', 'assignee', 'moveHistory'])
            ->ordered()
            ->get();

        $project->load('members');

        $columns = collect(ItemStatus::cases())->mapWithKeys(fn ($status) => [
            $status->value => $items->filter(fn ($item) => $item->status === $status),
        ]);

        $wipLimits = app(BoardService::class)->wipLimits($project);

        return view('board.index', compact('project', 'columns', 'wipLimits'));
    }

    public function move(MoveBacklogItemRequest $request, Project $project, BacklogItem $backlog_item, BoardService $service): JsonResponse
    {
        if ($backlog_item->project_id !== $project->id) {
            abort(404);
        }

        $service->moveItem($backlog_item, $request->validatedStatus(), $request->user());

        return response()->json(['status' => 'moved']);
    }

    public function block(BlockBacklogItemRequest $request, Project $project, BacklogItem $backlog_item, BoardService $service): RedirectResponse
    {
        if ($backlog_item->project_id !== $project->id) {
            abort(404);
        }

        $service->blockItem($backlog_item, $request->validated('reason'), User::find($request->validated('owner_id')));

        return redirect()
            ->route('projects.board', $project)
            ->with('status', 'Card blocked.');
    }

    public function unblock(Project $project, BacklogItem $backlog_item, BoardService $service): RedirectResponse
    {
        Gate::authorize('board.update', $backlog_item);

        if ($backlog_item->project_id !== $project->id) {
            abort(404);
        }

        $service->unblockItem($backlog_item);

        return redirect()
            ->route('projects.board', $project)
            ->with('status', 'Card unblocked.');
    }
}
