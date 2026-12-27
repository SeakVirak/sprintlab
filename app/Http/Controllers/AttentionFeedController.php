<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\AttentionFeedService;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AttentionFeedController extends Controller
{
    public function index(Project $project, AttentionFeedService $service): View
    {
        Gate::authorize('backlog.viewAny', $project);

        $warnings = $service->feedForProject($project);

        return view('attention_feed.index', compact('project', 'warnings'));
    }
}
