<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Project $project): bool
    {
        if ($user->hasRole(UserRole::Admin)) {
            return true;
        }

        if ($user->hasRole(UserRole::PM) && $project->created_by === $user->id) {
            return true;
        }

        return $project->hasMember($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::PM);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->canManage($user, $project);
    }

    public function activate(User $user, Project $project): bool
    {
        return $this->canManage($user, $project);
    }

    public function changeProfile(User $user, Project $project): bool
    {
        return $this->canManage($user, $project);
    }

    public function manageMembers(User $user, Project $project): bool
    {
        return $this->canManage($user, $project);
    }

    public function viewSprints(User $user, Project $project): bool
    {
        return $this->view($user, $project) && $project->usesSprints();
    }

    protected function canManage(User $user, Project $project): bool
    {
        if ($user->hasRole(UserRole::Admin)) {
            return true;
        }

        if (! $user->hasRole(UserRole::PM)) {
            return false;
        }

        return $project->created_by === $user->id || $project->hasMember($user);
    }
}
