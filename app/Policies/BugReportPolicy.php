<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\BugReport;
use App\Models\Project;
use App\Models\User;

class BugReportPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return $project->hasMember($user)
            || $user->hasRole(UserRole::Admin, UserRole::PM);
    }

    public function view(User $user, Project $project, BugReport $bug): bool
    {
        return $this->viewAny($user, $project) && $bug->project_id === $project->id;
    }

    public function create(User $user, Project $project): bool
    {
        return $this->viewAny($user, $project);
    }
}
