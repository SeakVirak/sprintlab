<?php

namespace App\Http\Middleware;

use App\Models\Project;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;

/**
 * Tracks the "current project": the project from the URL, falling back to the
 * last opened project stored in the session. Shared with every view as
 * `$currentProject` (null when none is selected or the user cannot view it).
 */
class SetCurrentProject
{
    public function handle(Request $request, Closure $next)
    {
        if ($routeProject = $request->route('project')) {
            if ($routeProject instanceof Project) {
                session(['current_project_id' => $routeProject->id]);
            }
        }

        $currentProject = null;

        if (auth()->check() && $id = session('current_project_id')) {
            $project = Project::find($id);

            if ($project && Gate::allows('view', $project)) {
                $currentProject = $project;
            } else {
                session()->forget('current_project_id');
            }
        }

        View::share('currentProject', $currentProject);

        return $next($request);
    }
}
