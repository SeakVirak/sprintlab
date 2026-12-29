<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;

class BacklogPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return $project->hasMember($user)
            || $user->hasRole(UserRole::Admin, UserRole::PM);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->hasRole(UserRole::Admin)
            || ($user->hasRole(UserRole::PM, UserRole::ProductOwner)
                && $project->hasMember($user));
    }

    public function update(User $user, BacklogItem $item): bool
    {
        if ($user->hasRole(UserRole::Admin, UserRole::PM)) {
            return true;
        }

        // Product Owner can update only items belonging to a project they are a member of.
        if ($user->hasRole(UserRole::ProductOwner)) {
            return $item->project->hasMember($user);
        }

        return $item->created_by === $user->id
            || $item->assignee_id === $user->id;
    }

    public function delete(User $user, BacklogItem $item): bool
    {
        return $user->hasRole(UserRole::Admin, UserRole::PM)
            || $item->created_by === $user->id;
    }

    public function reorder(User $user, Project $project): bool
    {
        return $user->hasRole(UserRole::Admin)
            || ($user->hasRole(UserRole::PM, UserRole::ProductOwner)
                && $project->hasMember($user));
    }
}
