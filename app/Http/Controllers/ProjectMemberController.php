<?php

namespace App\Http\Controllers;

use App\Http\Requests\Projects\AddProjectMemberRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ProjectMemberController extends Controller
{
    public function store(AddProjectMemberRequest $request, Project $project): RedirectResponse
    {
        $project->members()->syncWithoutDetaching([(int) $request->validated('user_id')]);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'Team member added to the project.');
    }

    public function destroy(Project $project, User $user): RedirectResponse
    {
        Gate::authorize('manageMembers', $project);

        if ($user->id === $project->created_by) {
            return redirect()
                ->route('projects.show', $project)
                ->withErrors(['member' => 'The project creator cannot be removed from the project.']);
        }

        $project->members()->detach($user->id);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', "{$user->name} was removed from the project.");
    }
}
