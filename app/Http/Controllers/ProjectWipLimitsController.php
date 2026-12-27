<?php

namespace App\Http\Controllers;

use App\Http\Requests\Projects\UpdateProjectWipLimitsRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class ProjectWipLimitsController extends Controller
{
    public function update(UpdateProjectWipLimitsRequest $request, Project $project): RedirectResponse
    {
        $project->update(['wip_limits' => $request->validatedLimits()]);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', 'WIP limits updated.');
    }
}
