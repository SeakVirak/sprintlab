<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\BacklogItem;
use App\Models\Project;
use App\Models\User;
use App\Policies\BacklogPolicy;
use App\Policies\BoardPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(BacklogItem::class, BacklogPolicy::class);

        Gate::define('backlog.create', function (User $user, Project $project) {
            return $user->hasRole(UserRole::Admin)
                || ($user->hasRole(UserRole::PM, UserRole::ProductOwner)
                    && $project->hasMember($user));
        });

        Gate::define('backlog.reorder', function (User $user, Project $project) {
            return $user->hasRole(UserRole::Admin)
                || ($user->hasRole(UserRole::PM, UserRole::ProductOwner)
                    && $project->hasMember($user));
        });

        Gate::define('backlog.viewAny', function (User $user, Project $project) {
            return $project->hasMember($user)
                || $user->hasRole(UserRole::Admin, UserRole::PM);
        });

        Gate::define('board.update', function (User $user, BacklogItem $item) {
            return (new BoardPolicy)->update($user, $item);
        });
    }
}
