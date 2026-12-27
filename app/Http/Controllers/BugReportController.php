<?php

namespace App\Http\Controllers;

use App\Http\Requests\BugReports\StoreBugReportRequest;
use App\Models\BugReport;
use App\Models\Project;
use App\Services\BugReportService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BugReportController extends Controller
{
    public function create(Project $project): View
    {
        Gate::authorize('create', [BugReport::class, $project]);

        $project->load('members');

        $relatedItems = $project->backlogItems()->ordered()->get();

        $notifiedBySeverity = [
            's1' => 'PM, Product Owner, and the related item’s developer',
            's2' => 'PM and Product Owner (plan within 1 working day)',
            's3' => 'No one — placed at the top of the backlog, labeled "Needs triage"',
            's4' => 'No one — placed at the top of the backlog, labeled "Needs triage"',
        ];

        return view('bug_reports.create', compact(
            'project',
            'relatedItems',
            'notifiedBySeverity'
        ));
    }

    public function store(StoreBugReportRequest $request, Project $project, BugReportService $service)
    {
        $bug = $service->report($project, $request->validated(), $request->user());

        return redirect()
            ->route('projects.bug_reports.show', [$project, $bug])
            ->with('status', 'Bug report filed.');
    }

    public function show(Project $project, BugReport $bug): View
    {
        Gate::authorize('view', [BugReport::class, $project]);

        if ($bug->project_id !== $project->id) {
            abort(404);
        }

        $bug->load('project', 'relatedItem', 'reporter');

        return view('bug_reports.show', compact('project', 'bug'));
    }
}
