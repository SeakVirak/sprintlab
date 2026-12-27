<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;

class BoardPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return $project->hasMember($user)
            || $user->hasRole(UserRole::Admin, UserRole::PM);
    }

    public function update(User $user, BacklogItem $item): bool
    {
        $project = $item->project;

        if ($user->hasRole(UserRole::Admin, UserRole::PM)) {
            return true;
        }

        if ($user->hasRole(UserRole::ProductOwner)) {
            return $project->hasMember($user);
        }

        return $item->created_by === $user->id
            || $item->assignee_id === $user->id;
    }
}
